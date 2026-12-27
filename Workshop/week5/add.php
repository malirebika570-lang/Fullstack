<?php
require 'auth_check.php';
require 'connect.php';

// Get all courses for the dropdown
$stmt = $pdo->query(
    'SELECT CourseID, CourseName FROM Courses'
);
$courses = $stmt->fetchAll();

$errors = [];

$title = '';
$type = '';
$url = '';
$courseID = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get form values
    $title = trim($_POST['title'] ?? '');
    $type = $_POST['type'] ?? '';
    $url = trim($_POST['url'] ?? '');
    $courseID = $_POST['courseID'] ?? '';

    // Validate title
    if ($title === '') {
        $errors[] = 'Please enter a resource title.';
    }

    // Validate resource type
    if (!in_array($type, ['Video', 'PDF', 'Audio'], true)) {
        $errors[] = 'Please select a valid resource type.';
    }

    // Validate URL
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a valid URL.';
    }

    // Validate course ID
    $courseID = filter_var($courseID, FILTER_VALIDATE_INT);

    if ($courseID === false || $courseID < 1) {
        $errors[] = 'Please select a valid course.';
    } else {
        $checkCourse = $pdo->prepare(
            'SELECT CourseID FROM Courses WHERE CourseID = :id'
        );
        $checkCourse->execute(['id' => $courseID]);

        if (!$checkCourse->fetch()) {
            $errors[] = 'The selected course does not exist.';
        }
    }

    // Handle image upload
    $thumbnailFile = null;
    $uploadedPath = null;

    if (isset($_FILES['file']) &&
        $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'There was a problem uploading the image.';

        } elseif ($_FILES['file']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The image must be smaller than 2 MB.';

        } else {
            // Check the actual image type
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($_FILES['file']['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$mimeType])) {
                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';
            } else {
                // Generate a random filename
                $extension = $allowedTypes[$mimeType];
                $thumbnailFile = bin2hex(random_bytes(16)) . '.' . $extension;

                // Set the uploads folder path
                $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;

                // Create the folder if it does not exist
                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0775, true);
                }

                // Check folder access
                if (!is_dir($uploadDirectory)) {
                    $errors[] = 'PHP cannot find the uploads folder.';
                } elseif (!is_writable($uploadDirectory)) {
                    $errors[] = 'PHP does not have permission to write in the uploads folder.';
                } else {
                    $uploadedPath = $uploadDirectory . $thumbnailFile;
                }
            }
        }
    }

    // Insert resource if there are no errors
    if (empty($errors)) {

        try {
            // Move the uploaded image
            if ($thumbnailFile !== null) {
                if (!move_uploaded_file(
                    $_FILES['file']['tmp_name'],
                    $uploadedPath
                )) {
                    throw new RuntimeException('Image upload failed.');
                }
            }

            // Insert resource into database
            $stmt = $pdo->prepare(
                'INSERT INTO Resources
                (ResourceTitle, ResourceType, ResourceURL, CourseID, ThumbnailFile)
                VALUES
                (:title, :type, :url, :courseID, :thumbnail)'
            );

            $stmt->execute([
                'title' => $title,
                'type' => $type,
                'url' => $url,
                'courseID' => $courseID,
                'thumbnail' => $thumbnailFile
            ]);

            header('Location: index.php');
            exit;

        } catch (Throwable $e) {

            // Remove uploaded image if database insert fails
            if ($uploadedPath !== null && file_exists($uploadedPath)) {
                unlink($uploadedPath);
            }

            error_log($e->getMessage());
            $errors[] = 'The resource could not be added. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Learning Resource</title>
</head>
<body>

    <h1>Add New Learning Resource</h1>

    <?php if (!empty($errors)): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <div>
            <label for="title">Resource Title:</label>
            <input
                type="text"
                name="title"
                id="title"
                value="<?php echo htmlspecialchars($title); ?>"
                required
            >
        </div>

        <br>

        <div>
            <label for="type">Resource Type:</label>
            <select name="type" id="type" required>
                <option value="">Select Type</option>

                <option value="Video"
                    <?php if ($type === 'Video') echo 'selected'; ?>>
                    Video
                </option>

                <option value="PDF"
                    <?php if ($type === 'PDF') echo 'selected'; ?>>
                    PDF
                </option>

                <option value="Audio"
                    <?php if ($type === 'Audio') echo 'selected'; ?>>
                    Audio
                </option>
            </select>
        </div>

        <br>

        <div>
            <label for="url">Resource URL:</label>
            <input
                type="url"
                name="url"
                id="url"
                value="<?php echo htmlspecialchars($url); ?>"
                required
            >
        </div>

        <br>

        <div>
            <label for="courseID">Course:</label>
            <select name="courseID" id="courseID" required>
                <option value="">Select Course</option>

                <?php foreach ($courses as $course): ?>
                    <option
                        value="<?php echo (int) $course['CourseID']; ?>"
                        <?php
                        if ((string) $courseID ===
                            (string) $course['CourseID']) {
                            echo 'selected';
                        }
                        ?>
                    >
                        <?php echo htmlspecialchars($course['CourseName']); ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <br>

        <div>
            <label for="file">Upload Thumbnail:</label>
            <input
                type="file"
                name="file"
                id="file"
                accept="image/jpeg,image/png,image/webp"
            >
            <p>Allowed formats: JPG, PNG, WEBP. Maximum size: 2 MB.</p>
        </div>

        <br>

        <button type="submit">Add Resource</button>
        <a href="index.php">Cancel</a>

    </form>

</body>
</html>
