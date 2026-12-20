<?php
/*
 * add_note.php
 * Adds a note to one existing book.
 *
 * Student : Anas Ahmed Hassan
 * ID      : 2505024
 *
 * The notes table has a foreign key to books(id), so a note must always
 * belong to a real book. MySQL rejects an insert for a missing book.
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
// 2. Read the posted values
// ===========================================================================
$bookId   = isset($_POST['book_id']) ? (int) $_POST['book_id'] : 0;
$noteText = post_value('note_text');

if ($bookId < 1) {
    flash('error', 'Choose a book before adding a note.');
    redirect('index.php#library');
}

// ===========================================================================
// 3. Validate the note and reopen the dialog if it cannot be saved
// ===========================================================================
if ($noteText === '' || strlen($noteText) > 1000) {
    $message = 'The note cannot be empty.';
    if ($noteText !== '') {
        $message = 'Keep notes under 1,000 characters.';
    }

    $_SESSION['form'] = array(
        'open'  => 'note',
        'id'    => $bookId,
        'draft' => $noteText,
    );

    flash('error', $message);
    redirect('index.php#library');
}

// ===========================================================================
// 4. Insert the note. The foreign key rejects a book that no longer exists.
// ===========================================================================
try {
    $insert = db()->prepare(
        'INSERT INTO notes (book_id, note_text) VALUES (?, ?)'
    );
    $insert->execute(array($bookId, $noteText));

    flash('success', 'Your note was added.');
} catch (PDOException $exception) {
    error_log('add_note failed: ' . $exception->getMessage());
    flash('error', 'The note could not be saved. The book may have been deleted.');
}

// ===========================================================================
// 5. Redirect back to the library
// ===========================================================================
redirect('index.php#library');
