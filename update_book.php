<?php
/*
 * update_book.php
 * Handles the "Edit book" form.
 *
 * Student : Anas Ahmed Hassan
 * ID      : 2505024
 *
 * The progress percentage is never sent by the browser. It is calculated
 * again from current_page and total_pages whenever it is needed.
 *
 * References: lecture 9 and lecture 10 (PHP basics), W3Schools PHP/PDO.
 */

require_once 'db.php';

// ===========================================================================
// 1. Only a submitted form may update a book
// ===========================================================================
if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// ===========================================================================
// 2. Read and check the book id
// ===========================================================================
$bookId = isset($_POST['book_id']) ? (int) $_POST['book_id'] : 0;

if ($bookId < 1) {
    flash('error', 'No book was selected for updating.');
    redirect('index.php#library');
}

// ===========================================================================
// 3. Make sure the book still exists
// ===========================================================================
try {
    $find = db()->prepare('SELECT id FROM books WHERE id = ? LIMIT 1');
    $find->execute(array($bookId));

    if (!$find->fetch()) {
        flash('error', 'That book could not be found. It may have been deleted.');
        redirect('index.php#library');
    }
} catch (PDOException $exception) {
    error_log('update_book lookup failed: ' . $exception->getMessage());
    flash('error', 'The book could not be loaded. Please try again.');
    redirect('index.php#library');
}

// ===========================================================================
// 4. Read the posted values
// ===========================================================================
$title         = post_value('title');
$author        = post_value('author');
$totalPagesRaw = post_value('total_pages');
$currentRaw    = post_value('current_page');
$startDate     = post_value('start_date');
$status        = safe_status(post_value('status'));

$errors = array();

// ===========================================================================
// 5. Validate the values (the same rules as add_book.php)
// ===========================================================================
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

$totalPages = 0;
if ($totalPagesRaw === '' || !ctype_digit($totalPagesRaw)) {
    $errors[] = 'Total pages must be a whole number.';
} else {
    $totalPages = (int) $totalPagesRaw;

    if ($totalPages < 1 || $totalPages > 20000) {
        $errors[] = 'Total pages must be between 1 and 20,000.';
    }
}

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
// 6. On an error, reopen the edit dialog with the typed values
// ===========================================================================
if (count($errors) > 0) {
    $_SESSION['form'] = array(
        'open' => 'edit',
        'id'   => $bookId,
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
// 7. Update the row with a prepared statement
// ===========================================================================
try {
    // An empty date is stored as NULL, which means "no start date".
    $startDateValue = null;
    if ($startDate !== '') {
        $startDateValue = $startDate;
    }

    $sql = 'UPDATE books
               SET title = ?,
                   author = ?,
                   total_pages = ?,
                   current_page = ?,
                   start_date = ?,
                   status = ?,
                   updated_at = CURRENT_TIMESTAMP
             WHERE id = ?';

    $update = db()->prepare($sql);
    $update->execute(array(
        $title,
        $author,
        $totalPages,
        $currentPage,
        $startDateValue,
        $status,
        $bookId,
    ));

    $percent = progress_percent($currentPage, $totalPages);

    flash(
        'success',
        '“' . $title . '” was updated. Reading progress is now ' . $percent . '%.'
    );
} catch (PDOException $exception) {
    error_log('update_book failed: ' . $exception->getMessage());
    flash('error', 'The book could not be updated. Please try again.');
}

// ===========================================================================
// 8. Redirect back to the library
// ===========================================================================
redirect('index.php#library');
