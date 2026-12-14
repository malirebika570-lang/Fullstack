
<?php
// Include the functions from the other PHP file
require_once 'functions.php';

// Test require_once by including it again
require_once 'functions.php';

// Store all course details in an array
$featuredCourses = [
    [
        "title" => "Web Development",
        "description" => "Learn HTML, CSS and create your own websites.",
        "image" => "https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=600",
        "alt" => "Web development workspace",
        "category" => [
            "Name" => "Development",
            "Level" => "Beginner",
            "Length" => "6 weeks"
        ]
    ],
    [
        "title" => "Graphic Design",
        "description" => "Explore creativity and learn graphic design basics.",
        "image" => "https://images.unsplash.com/photo-1545235617-9465d2a55698?w=600",
        "alt" => "Graphic design workspace",
        "category" => [
            "Name" => "Design",
            "Level" => "Intermediate",
            "Length" => "8 weeks"
        ]
    ],
    [
        "title" => "Data Science",
        "description" => "Understand data and learn basic data analysis.",
        "image" => "https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600",
        "alt" => "Data analysis charts",
        "category" => [
            "Name" => "Technology",
            "Level" => "Beginner",
            "Length" => "5 weeks"
        ]
    ]
];

// Get only the beginner courses
$beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");

// Get the course titles and their duration
$courseSummaries = getCourseSummaries($featuredCourses);

// Calculate the total study time
$totalWeeks = getTotalWeeks($featuredCourses);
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
                </ul>
            </nav>
        </header>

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

        <!-- Search section -->
        <section class="search-section">
            <h2>Find Your Course</h2>
            <input type="text" placeholder="Search for courses...">
            <button type="button">Search</button>
        </section>

        <!-- Display all courses using foreach -->
        <section class="courses" id="courses">
            <h2>Popular Courses</h2>

            <div class="course-container">

                <?php foreach ($featuredCourses as $course): ?>

                    <article class="course-card">
                        <img src="<?php echo htmlspecialchars($course['image']); ?>"
                            alt="<?php echo htmlspecialchars($course['alt']); ?>">

                        <h3><?php echo htmlspecialchars($course['title']); ?></h3>

                        <p><?php echo htmlspecialchars($course['description']); ?></p>

                        <p>Category: <?php echo htmlspecialchars($course['category']['Name']); ?></p>

                        <p>Level: <?php echo htmlspecialchars($course['category']['Level']); ?></p>

                        <p>Duration: <?php echo htmlspecialchars($course['category']['Length']); ?></p>
                    </article>

                <?php endforeach; ?>

            </div>
        </section>

        <!-- Display only beginner courses -->
        <section class="courses">
            <h2>Beginner Courses</h2>

            <div class="course-container">

                <?php foreach ($beginnerCourses as $course): ?>

                    <article class="course-card">
                        <img src="<?php echo htmlspecialchars($course['image']); ?>"
                            alt="<?php echo htmlspecialchars($course['alt']); ?>">

                        <h3><?php echo htmlspecialchars($course['title']); ?></h3>

                        <p><?php echo htmlspecialchars($course['description']); ?></p>

                        <p>Duration: <?php echo htmlspecialchars($course['category']['Length']); ?></p>
                    </article>

                <?php endforeach; ?>

            </div>
        </section>

        <!-- Show course summaries and total study time -->
        <section class="courses">
            <h2>Course Information</h2>

            <ul>
                <?php foreach ($courseSummaries as $summary): ?>
                    <li><?php echo htmlspecialchars($summary); ?></li>
                <?php endforeach; ?>
            </ul>

            <h3>Total Study Time: <?php echo formatDuration($totalWeeks); ?></h3>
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
