<?php
require 'auth_check.php';
require 'connect.php';

// Get the resource ID
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

// Find the resource and its thumbnail
$stmt = $pdo->prepare(
    'SELECT ResourceID, ResourceTitle, ThumbnailFile
     FROM Resources
     WHERE ResourceID = :id'
);

$stmt->execute(['id' => $id]);
$resource = $stmt->fetch();

if (!$resource) {
    exit('Record not found.');
}

$error = '';

// Delete when the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Delete the resource from the database
        $del = $pdo->prepare(
            'DELETE FROM Resources WHERE ResourceID = :id'
        );

        $del->execute(['id' => $id]);

        // Delete the thumbnail image if it exists
        if (!empty($resource['ThumbnailFile'])) {
            $thumbnailPath = __DIR__ . '/uploads/' .
                basename($resource['ThumbnailFile']);

            if (is_file($thumbnailPath)) {
                unlink($thumbnailPath);
            }
        }

        // Return to the main page
        header('Location: index.php');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This resource could not be deleted.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Resource</title>
</head>
<body>

    <h1>Delete Resource</h1>

    <?php if ($error): ?>
        <p><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <p>
        Are you sure you want to delete
        <strong>
            <?php echo htmlspecialchars($resource['ResourceTitle']); ?>
        </strong>?
    </p>

    <form method="POST">
        <button type="submit">Yes, Delete</button>
        <a href="index.php">Cancel</a>
    </form>

</body>
</html>
