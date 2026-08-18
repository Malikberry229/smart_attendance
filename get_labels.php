<?php
// get_labels.php
$directory = 'labeled_images';
$labels = [];

// Check if the folder exists
if (is_dir($directory)) {
    // Scan the directory, removing '.' and '..'
    $folders = array_diff(scandir($directory), array('..', '.'));
    
    foreach ($folders as $folder) {
        // Only add if it is a real folder
        if (is_dir($directory . '/' . $folder)) {
            $labels[] = $folder;
        }
    }
}

// Return the list as JSON so JavaScript can read it
header('Content-Type: application/json');
echo json_encode($labels);
?>