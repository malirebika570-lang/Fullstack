<?php
// Connect to the database
require_once 'connect.php';

// Get search, course and page values
$search = trim($_GET['q'] ?? '');

$courseId = filter_var(
    $_GET['course'] ?? '',
    FILTER_VALIDATE_INT
);

if ($courseId === false || $courseId < 1) {
    $courseId = '';
}

$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);

if ($page === false || $page < 1) {
    $page = 1;
}

// Number of resources displayed per page
$limit = 10;

// Prepare search and filter conditions
$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'r.ResourceTitle LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($courseId !== '') {
    $where[] = 'r.CourseID = :course';
    $params['course'] = $courseId;
}

// Build the WHERE part of the SQL query
$whereSQL = '';

if ($where) {
    $whereSQL = ' WHERE ' . implode(' AND ', $where);
}

// Count matching resources
$countStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM Resources r
     INNER JOIN Courses c ON r.CourseID = c.CourseID'
     . $whereSQL
);

$countStmt->execute($params);
$totalFiltered = (int) $countStmt->fetchColumn();

// Calculate total pages
$totalPages = max(1, ceil($totalFiltered / $limit));

// Make sure the page number is valid
if ($page > $totalPages) {
    $page = $totalPages;
}

// Calculate the starting position
$offset = ($page - 1) * $limit;

// Get resources for the current page
$stmt = $pdo->prepare(
    'SELECT
        r.ResourceID,
        r.ResourceTitle AS title,
        r.ResourceType,
        r.ResourceURL,
        r.ThumbnailFile,
        c.CourseName,
        c.Description,
        c.Category,
        c.Level,
        c.DurationWeeks
     FROM Resources r
     INNER JOIN Courses c ON r.CourseID = c.CourseID'
     . $whereSQL .
    ' ORDER BY r.ResourceID DESC
      LIMIT :limit OFFSET :offset'
);

// Add search and filter values
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

// Add pagination values
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

// Execute the query
$stmt->execute();
$resources = $stmt->fetchAll();

// Get beginner resources
$beginnerStmt = $pdo->prepare(
    'SELECT
        r.ResourceID,
        r.ResourceTitle AS title,
        r.ResourceType,
        r.ResourceURL,
        r.ThumbnailFile,
        c.CourseName,
        c.Description,
        c.Category,
        c.Level,
        c.DurationWeeks
     FROM Resources r
     INNER JOIN Courses c ON r.CourseID = c.CourseID
     WHERE c.Level = :level
     ORDER BY r.ResourceID DESC'
);

$beginnerStmt->execute(['level' => 'Beginner']);
$beginnerResources = $beginnerStmt->fetchAll();

// Get all courses for the filter dropdown
$courses = $pdo->query(
    'SELECT CourseID, CourseName
     FROM Courses
     ORDER BY CourseName'
)->fetchAll();

// Count all resources
$totalResources = (int) $pdo->query(
    'SELECT COUNT(*) FROM Resources'
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skillora - Online Learning Platform</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- navigation -->
    <header class="navbar">
        <h1 class="logo">Skillora</h1>

        <nav>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#courses">Courses</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#resources">Explore</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <main>

        <!-- Main section -->
        <section class="hero" id="home">
            <div class="hero-text">
                <h2>Learn New Skills, Build Strong Future</h2>
                <p>Start learning new skills and improve your knowledge with Skillora.</p>
                <a href="#courses" class="btn">Explore Courses</a>
            </div>

            <figure class="hero-image">
                <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=600"
                    alt="Students learning together">
                <figcaption>Students learning together in an online learning environment.</figcaption>
            </figure>
        </section>

        <!-- Search and filter section -->
        <section class="search-section">
            <h2>Find Your Course</h2>

            <form method="GET" action="index.php">

                <input
                    type="text"
                    name="q"
                    placeholder="Search by resource title..."
                    value="<?php echo htmlspecialchars($search); ?>">

                <select name="course">
                    <option value="">All Courses</option>

                    <?php foreach ($courses as $course): ?>
                        <option
                            value="<?php echo (int) $course['CourseID']; ?>"
                            <?php echo (string) $course['CourseID'] === (string) $courseId ? 'selected' : ''; ?>>

                            <?php echo htmlspecialchars($course['CourseName']); ?>

                        </option>
                    <?php endforeach; ?>

                </select>

                <button type="submit">Search</button>

                <a href="index.php">Reset</a>

            </form>
        </section>

        <!-- Display database resources -->
        <section class="courses" id="courses">
            <h2>Popular Learning Resources</h2>

            <p>
                Showing <?php echo count($resources); ?>
                of <?php echo $totalFiltered; ?> matching resources.
            </p>

            <div class="course-container">

                <?php if (count($resources) > 0): ?>

                    <?php foreach ($resources as $resource): ?>

                        <article class="course-card">

                            <!-- Display thumbnail image -->
                            <?php if (!empty($resource['ThumbnailFile'])): ?>
                                <img
                                    src="uploads/<?php echo htmlspecialchars(basename($resource['ThumbnailFile'])); ?>"
                                    alt="<?php echo htmlspecialchars($resource['title']); ?>"
                                    width="100%">
                            <?php else: ?>
                                <p>No thumbnail available.</p>
                            <?php endif; ?>

                            <h3>
                                <?php echo htmlspecialchars($resource['title']); ?>
                            </h3>

                            <p>
                                <?php echo htmlspecialchars($resource['Description']); ?>
                            </p>

                            <p>
                                Course: <?php echo htmlspecialchars($resource['CourseName']); ?>
                            </p>

                            <p>
                                Category: <?php echo htmlspecialchars($resource['Category']); ?>
                            </p>

                            <p>
                                Level: <?php echo htmlspecialchars($resource['Level']); ?>
                            </p>

                            <p>
                                Duration: <?php echo htmlspecialchars($resource['DurationWeeks']); ?> weeks
                            </p>

                            <p>
                                Resource Type: <?php echo htmlspecialchars($resource['ResourceType']); ?>
                            </p>

                            <p>
                                <a href="<?php echo htmlspecialchars($resource['ResourceURL']); ?>"
                                   target="_blank" rel="noopener noreferrer">
                                    Open Resource
                                </a>
                            </p>

                            <!-- Edit and Delete links -->
                            <p>
                                <a href="edit.php?id=<?php echo (int) $resource['ResourceID']; ?>">Edit</a>

                                <a href="delete.php?id=<?php echo (int) $resource['ResourceID']; ?>">Delete</a>
                            </p>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>No resources found.</p>

                <?php endif; ?>

            </div>

            <!-- Pagination -->
            <?php if ($totalFiltered > 0 && $totalPages > 1): ?>

                <div class="pagination">

                    <?php if ($page > 1): ?>
                        <a href="?q=<?php echo urlencode($search); ?>&course=<?php echo urlencode((string) $courseId); ?>&page=<?php echo $page - 1; ?>">
                            Previous
                        </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <a href="?q=<?php echo urlencode($search); ?>&course=<?php echo urlencode((string) $courseId); ?>&page=<?php echo $i; ?>">
                            <?php echo $i; ?>
                        </a>

                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?q=<?php echo urlencode($search); ?>&course=<?php echo urlencode((string) $courseId); ?>&page=<?php echo $page + 1; ?>">
                            Next
                        </a>
                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </section>

        <!-- Display beginner resources -->
        <section class="courses">
            <h2>Beginner Resources</h2>

            <div class="course-container">

                <?php if (count($beginnerResources) > 0): ?>

                    <?php foreach ($beginnerResources as $resource): ?>

                        <article class="course-card">

                            <?php if (!empty($resource['ThumbnailFile'])): ?>
                                <img
                                    src="uploads/<?php echo htmlspecialchars(basename($resource['ThumbnailFile'])); ?>"
                                    alt="<?php echo htmlspecialchars($resource['title']); ?>"
                                    width="100%">
                            <?php else: ?>
                                <p>No thumbnail available.</p>
                            <?php endif; ?>

                            <h3>
                                <?php echo htmlspecialchars($resource['title']); ?>
                            </h3>

                            <p>
                                Course: <?php echo htmlspecialchars($resource['CourseName']); ?>
                            </p>

                            <p>
                                <?php echo htmlspecialchars($resource['Description']); ?>
                            </p>

                            <p>
                                <a href="<?php echo htmlspecialchars($resource['ResourceURL']); ?>"
                                   target="_blank" rel="noopener noreferrer">
                                    Open Resource
                                </a>
                            </p>

                            <!-- Edit and Delete links -->
                            <p>
                                <a href="edit.php?id=<?php echo (int) $resource['ResourceID']; ?>">Edit</a>

                                <a href="delete.php?id=<?php echo (int) $resource['ResourceID']; ?>">Delete</a>
                            </p>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>No beginner resources found.</p>

                <?php endif; ?>

            </div>
        </section>

        <!-- Show database information -->
        <section class="courses">
            <h2>Resource Information</h2>

            <p>
                Total Resources Available:
                <?php echo $totalResources; ?>
            </p>
        </section>

        <!-- About section -->
        <section class="about" id="about">
            <h2>About Skillora</h2>

            <p>Skillora is an online learning platform that helps students learn new skills and improve their knowledge.</p>

            <aside class="learning-tip">
                <h3>Learning Tip</h3>
                <p>Practice regularly and try to learn something new every day.</p>
            </aside>
        </section>

        <!-- Learning resources section -->
        <section class="resources" id="resources">
            <h2>Learning Resources</h2>

            <div class="resource-container">

                <article class="resource-card">
                    <h3>Video Lesson</h3>
                    <video controls width="100%">
                        <source src="videos/lesson.webm" type="video/webm">
                        Your browser does not support the video.
                    </video>
                </article>

                <article class="resource-card">
                    <h3>Audio Lesson</h3>
                    <audio controls>
                        <source src="audio/lesson.mp3" type="audio/mpeg">
                        Your browser does not support the audio.
                    </audio>
                </article>

            </div>
        </section>

    </main>

    <!-- footer -->
    <footer>
        <p>&copy; 2026 Skillora. All rights reserved.</p>
    </footer>

</body>
</html>
