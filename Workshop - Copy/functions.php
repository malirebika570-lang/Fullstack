
<?php

// Change the week number into a readable duration
function formatDuration($weeks) {
    if ($weeks == 1) {
        return "1 week";
    } else {
        return $weeks . " weeks";
    }
}

// Return courses that match the selected level
function getCoursesByLevel($courses, $level) {
    return array_filter($courses, function($course) use ($level) {
        return $course["category"]["Level"] == $level;
    });
}

// Create a list containing course names and durations
function getCourseSummaries($courses) {
    return array_map(function($course) {
        $weeks = (int) $course["category"]["Length"];

        return $course["title"] . " (" . formatDuration($weeks) . ")";
    }, $courses);
}

// Add the duration of all courses together
function getTotalWeeks($courses) {
    return array_reduce($courses, function($total, $course) {
        return $total + (int) $course["category"]["Length"];
    }, 0);
}

?>
