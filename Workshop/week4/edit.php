<?php
// Connect to the database
require_once 'connect.php';

// Get the resource ID
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

// Check whether the ID is valid
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

// Get the existing resource details
$stmt = $pdo->prepare(
    'SELECT ResourceID, ResourceTitle, ResourceType, ResourceURL,
            CourseID, ThumbnailFile
     FROM Resources
     WHERE ResourceID = :id'
);

$stmt->execute(['id' => $id]);
$resource = $stmt->fetch();

// Check whether the resource exists
if (!$resource) {
    exit('Resource not found.');
}

// Store the existing values
$title = $resource['ResourceTitle'];
$resourceType = $resource['ResourceType'];
$url = $resource['ResourceURL'];
$courseId = (int) $resource['CourseID'];
$oldThumbnail = $resource['ThumbnailFile'];

$errors = [];

// Check when the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get the submitted values
    $title = trim($_POST['title'] ?? '');
    $resourceType = $_POST['resource_type'] ?? '';
    $url = trim($_POST['url'] ?? '');
    $courseId = filter_var(
        $_POST['course_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    // Validate the title
    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Please enter a valid resource title.';
    }

    // Validate the resource type
    $allowedTypes = ['Video', 'PDF', 'Audio'];

    if (!in_array($resourceType, $allowedTypes, true)) {
        $errors[] = 'Please select a valid resource type.';
    }

    // Validate the URL
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a valid URL.';
    }

    // Validate the course
    if ($courseId === false || $courseId < 1) {
        $errors[] = 'Please choose a valid course.';
    } else {
        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM Courses WHERE CourseID = :id'
        );

        $check->execute(['id' => $courseId]);

        if (!$check->fetchColumn()) {
            $errors[] = 'Please choose an existing course.';
        }
    }

    // Keep the existing image by default
    $thumbnailFile = $oldThumbnail;
    $uploadedPath = null;

    // Check whether a new image was selected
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

            $allowedImages = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedImages[$mimeType])) {
                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';

            } else {
                // Generate a random filename
                $extension = $allowedImages[$mimeType];
                $thumbnailFile = bin2hex(random_bytes(16)) . '.' . $extension;

                // Set the uploads folder path
                $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;

                // Create the folder if it does not exist
                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0775, true);
                }

                // Check folder access
                if (!is_dir($uploadDirectory) ||
                    !is_writable($uploadDirectory)) {
                    $errors[] = 'PHP cannot write to the uploads folder.';
                } else {
                    $uploadedPath = $uploadDirectory . $thumbnailFile;
                }
            }
        }
    }

    // Update the resource if there are no errors
    if (empty($errors)) {

        try {
            // Move the new image into the uploads folder
            if ($uploadedPath !== null) {
                if (!move_uploaded_file(
                    $_FILES['file']['tmp_name'],
                    $uploadedPath
                )) {
                    throw new RuntimeException('Image upload failed.');
                }
            }

            // Update the resource in the database
            $update = $pdo->prepare(
                'UPDATE Resources
                 SET ResourceTitle = :title,
                     ResourceType = :type,
                     ResourceURL = :url,
                     CourseID = :course,
                     ThumbnailFile = :thumbnail
                 WHERE ResourceID = :id'
            );

            $update->execute([
                'title' => $title,
                'type' => $resourceType,
                'url' => $url,
                'course' => $courseId,
                'thumbnail' => $thumbnailFile,
                'id' => $id
            ]);

            // Delete the old image after successful replacement
            if ($uploadedPath !== null &&
                !empty($oldThumbnail)) {

                $oldPath = __DIR__ . '/uploads/' . basename($oldThumbnail);

                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            // Return to the main page
            header('Location: index.php');
            exit;

        } catch (Throwable $e) {

            // Remove the new image if the update fails
            if ($uploadedPath !== null &&
                file_exists($uploadedPath)) {
                unlink($uploadedPath);
            }

            error_log($e->getMessage());
            $errors[] = 'The resource could not be updated. Please try again.';
        }
    }
}

// Get courses for the dropdown menu
$courses = $pdo->query(
    'SELECT CourseID, CourseName
     FROM Courses
     ORDER BY CourseName'
)->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Resource - Skillora</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <h1>Edit Learning Resource</h1>

    <!-- Display validation errors -->
    <?php if ($errors): ?>
        <?php foreach ($errors as $error): ?>
            <p><?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Edit resource form -->
    <form method="POST" enctype="multipart/form-data">

        <label for="title">Resource Title:</label>
        <input
            type="text"
            id="title"
            name="title"
            value="<?php echo htmlspecialchars($title); ?>"
            required
        >

        <br><br>

        <label for="resource_type">Resource Type:</label>

        <select id="resource_type" name="resource_type" required>
            <option value="">Select Type</option>

            <option value="Video" <?php echo $resourceType === 'Video' ? 'selected' : ''; ?>>
                Video
            </option>

            <option value="PDF" <?php echo $resourceType === 'PDF' ? 'selected' : ''; ?>>
                PDF
            </option>

            <option value="Audio" <?php echo $resourceType === 'Audio' ? 'selected' : ''; ?>>
                Audio
            </option>
        </select>

        <br><br>

        <label for="url">Resource URL:</label>
        <input
            type="url"
            id="url"
            name="url"
            value="<?php echo htmlspecialchars($url); ?>"
            required
        >

        <br><br>

        <label for="course_id">Course:</label>

        <select id="course_id" name="course_id" required>
            <option value="">Select Course</option>

            <?php foreach ($courses as $course): ?>

                <option
                    value="<?php echo (int) $course['CourseID']; ?>"
                    <?php echo (int) $course['CourseID'] === $courseId ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($course['CourseName']); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <!-- Image upload -->
        <label for="file">Change Thumbnail:</label>
        <input
            type="file"
            name="file"
            id="file"
            accept="image/jpeg,image/png,image/webp"
        >

        <p>Allowed formats: JPG, PNG, WEBP. Maximum size: 2 MB.</p>

        <?php if (!empty($oldThumbnail)): ?>
            <p>Current thumbnail:</p>
            <img
                src="uploads/<?php echo htmlspecialchars(basename($oldThumbnail)); ?>"
                alt="Current thumbnail"
                width="150"
            >
        <?php else: ?>
            <p>No thumbnail uploaded yet.</p>
        <?php endif; ?>

        <br><br>

        <button type="submit">Save Changes</button>

        <a href="index.php">Cancel</a>

    </form>

</body>
</html>
