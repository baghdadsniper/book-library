<?php
/*
 * delete_book.php
 * Deletes one book and, through the foreign key, its notes.
 *
 * Student : Anas Ahmed Hassan
 * ID      : 2505024
 *
 * The confirmation prompt in the browser is only a convenience. The server
 * still checks the request method and the book id before deleting anything.
 *
 * References: lecture 9 and lecture 10 (PHP basics), W3Schools PHP/PDO.
 */

require_once 'db.php';

// ===========================================================================
// 1. Accept POST only
// ===========================================================================
if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// ===========================================================================
// 2. Read and check the book id
// ===========================================================================
$bookId = isset($_POST['book_id']) ? (int) $_POST['book_id'] : 0;

if ($bookId < 1) {
    flash('error', 'No book was selected for deletion.');
    redirect('index.php#library');
}

// ===========================================================================
// 3. Delete the row. The notes table uses ON DELETE CASCADE, so all notes
//    that belong to this book are removed by MySQL as well.
// ===========================================================================
try {
    $delete = db()->prepare('DELETE FROM books WHERE id = ?');
    $delete->execute(array($bookId));

    if ($delete->rowCount() > 0) {
        flash('success', 'The book and all of its notes were deleted.');
    } else {
        flash('error', 'That book could not be found. It may already be deleted.');
    }
} catch (PDOException $exception) {
    error_log('delete_book failed: ' . $exception->getMessage());
    flash('error', 'The book could not be deleted. Please try again.');
}

// ===========================================================================
// 4. Redirect back to the library
// ===========================================================================
redirect('index.php#library');
