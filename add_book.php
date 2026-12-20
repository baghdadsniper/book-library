<?php
/*
 * add_book.php
 * Handles the "Add a book" form.
 *
 * Student : Anas Ahmed Hassan
 * ID      : 2505024
 *
 * Flow:
 *   1. Only accept a POST request.
 *   2. Clean and validate the form values.
 *   3. Insert one row with a prepared statement.
 *   4. Redirect back to index.php (Post/Redirect/Get).
 *
 * References: lecture 9 and lecture 10 (PHP basics), W3Schools PHP/PDO.
 */

require_once 'db.php';

// ===========================================================================
// 1. This page must be reached by submitting the form, not by typing a URL.
// ===========================================================================
if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// ===========================================================================
// 2. Read the posted values
// ===========================================================================
$title         = post_value('title');
$author        = post_value('author');
$totalPagesRaw = post_value('total_pages');
$currentRaw    = post_value('current_page');
$startDate     = post_value('start_date');
$status        = safe_status(post_value('status'));

$errors = array();

// ===========================================================================
// 3. Validate the values on the server
// ===========================================================================
// The browser also checks these fields, but server-side validation is the
// one that protects the database.
if ($title === '') {
    $errors[] = 'Please enter the book title.';
} elseif (strlen($title) > 255) {
    $errors[] = 'The title cannot be longer than 255 characters.';
}

if ($author === '') {
    $errors[] = 'Please enter the author name.';
} elseif (strlen($author) > 255) {
    $errors[] = 'The author name cannot be longer than 255 characters.';
}

// Total pages must be a whole number between 1 and 20,000.
$totalPages = 0;
if ($totalPagesRaw === '' || !ctype_digit($totalPagesRaw)) {
    $errors[] = 'Total pages must be a whole number.';
} else {
    $totalPages = (int) $totalPagesRaw;

    if ($totalPages < 1 || $totalPages > 20000) {
        $errors[] = 'Total pages must be between 1 and 20,000.';
    }
}

// An empty current page means the reader has not started the book yet.
$currentPage = 0;
if ($currentRaw !== '') {
    if (!ctype_digit($currentRaw)) {
        $errors[] = 'The current page must be a whole number.';
    } else {
        $currentPage = (int) $currentRaw;
    }
}

if ($totalPages > 0 && $currentPage > $totalPages) {
    $errors[] = 'The current page cannot be greater than the total pages.';
}

// The start date is optional, but when it is sent it must be a real date.
if (!valid_date($startDate)) {
    $errors[] = 'The start date must be a valid date.';
}

// Keep the status and the page numbers consistent.
if ($status === 'completed' && $totalPages > 0) {
    $currentPage = $totalPages;
} elseif ($status === 'not_started') {
    $currentPage = 0;
} elseif ($totalPages > 0 && $currentPage === $totalPages) {
    $status = 'completed';
}

// ===========================================================================
// 4. If validation failed, go back and reopen the add dialog
// ===========================================================================
if (count($errors) > 0) {
    $_SESSION['form'] = array(
        'open' => 'add',
        'old'  => array(
            'title'        => $title,
            'author'       => $author,
            'total_pages'  => $totalPagesRaw,
            'current_page' => $currentRaw,
            'start_date'   => $startDate,
            'status'       => $status,
        ),
    );

    flash('error', $errors[0]);
    redirect('index.php#library');
}

// ===========================================================================
// 5. Insert the new book with a prepared statement
// ===========================================================================
try {
    // An empty date is stored as NULL, which means "no start date".
    $startDateValue = null;
    if ($startDate !== '') {
        $startDateValue = $startDate;
    }

    $sql = 'INSERT INTO books (title, author, total_pages, current_page, start_date, status)
            VALUES (?, ?, ?, ?, ?, ?)';

    $insert = db()->prepare($sql);
    $insert->execute(array(
        $title,
        $author,
        $totalPages,
        $currentPage,
        $startDateValue,
        $status,
    ));

    flash('success', '“' . $title . '” was added to your library.');
} catch (PDOException $exception) {
    error_log('add_book failed: ' . $exception->getMessage());
    flash('error', 'The book could not be saved. Please try again.');
}

// ===========================================================================
// 6. Redirect so refreshing the page does not add the book again
// ===========================================================================
redirect('index.php#library');
