<?php
/*
 * db.php
 * Book Library - shared settings and helper functions.
 *
 * Student : Anas Ahmed Hassan
 * ID      : 2505024
 * Course  : Web Programming
 *
 * This file is included by every other PHP file. It keeps the database
 * settings in one place and provides small functions that the pages reuse.
 *
 * References:
 *   PHP basics .............. lecture 9 and lecture 10
 *   PHP sessions, PDO ....... W3Schools PHP tutorial
 */

// ===========================================================================
// 1. Database settings
// ===========================================================================
// These are the normal values for a local XAMPP installation.
// If your MySQL user or password is different, change them here.
define('DB_HOST', 'localhost');
define('DB_NAME', 'book_library');
define('DB_USER', 'root');
define('DB_PASS', '');

// Keep the "created" and "updated" dates in the local time zone.
date_default_timezone_set('Africa/Cairo');

// ===========================================================================
// 2. Session
// ===========================================================================
// A session stores a small amount of data on the server between requests.
// We use it for one-time messages and for reopening a form after an error.
// session_start() must run before any HTML is printed.
if (!isset($_SESSION)) {
    session_start();
}

// ===========================================================================
// 3. Database connection
// ===========================================================================
/*
 * db()
 * Opens one PDO connection and reuses it for the rest of the request.
 * PDO is used with prepared statements so user input is never pasted
 * directly into an SQL string.
 */
function db()
{
    static $pdo = null; // static keeps the value between function calls

    if ($pdo === null) {
        // The DSN tells PDO which database server, database and charset to use.
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        // Create the connection.
        $pdo = new PDO($dsn, DB_USER, DB_PASS);

        // Throw an exception when a query fails.
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Return each row as an associative array: $row['title'].
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // Use real MySQL prepared statements instead of emulated ones.
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    return $pdo;
}

// ===========================================================================
// 4. Output and input helpers
// ===========================================================================
/*
 * e()
 * Escapes text before it is printed inside HTML. This prevents a book title
 * or a note from being treated as HTML or JavaScript by the browser.
 */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/*
 * post_value()
 * Returns a trimmed value from the POST array. If the field was not sent,
 * an empty string is returned.
 */
function post_value($name)
{
    if (isset($_POST[$name])) {
        return trim((string) $_POST[$name]);
    }

    return '';
}

// ===========================================================================
// 5. Date, progress and status helpers
// ===========================================================================
/*
 * valid_date()
 * Checks an HTML5 date value in the YYYY-MM-DD format. An empty value is
 * allowed because the start date is optional.
 */
function valid_date($date)
{
    if ($date === '') {
        return true;
    }

    $parts = explode('-', $date);

    if (count($parts) !== 3) {
        return false;
    }

    if (strlen($parts[0]) !== 4 || strlen($parts[1]) !== 2 || strlen($parts[2]) !== 2) {
        return false;
    }

    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

/*
 * progress_percent()
 * Calculates the percentage from the two page numbers.
 * The result is always between 0 and 100.
 */
function progress_percent($currentPage, $totalPages)
{
    $currentPage = (int) $currentPage;
    $totalPages  = (int) $totalPages;

    if ($totalPages <= 0) {
        return 0;
    }

    $percent = (int) round(($currentPage / $totalPages) * 100);

    return max(0, min(100, $percent));
}

// The four values allowed by the status column in the database.
/*
 * status_options()
 * Returns the four reading statuses and their display labels. The array is
 * static, so one copy is kept for the whole request without a global variable.
 */
function status_options()
{
    static $options = array(
        'not_started' => 'Not started',
        'reading'     => 'Reading',
        'completed'   => 'Completed',
        'on_hold'     => 'On hold',
    );

    return $options;
}

/*
 * status_label()
 * Turns a database value into the text shown on the badge.
 */
function status_label($status)
{
    $options = status_options();

    if (isset($options[$status])) {
        return $options[$status];
    }

    return 'Unknown';
}

/*
 * safe_status()
 * Returns a valid status. Anything unexpected falls back to 'not_started'.
 */
function safe_status($status)
{
    $options = status_options();

    if (isset($options[$status])) {
        return $status;
    }

    return 'not_started';
}

// ===========================================================================
// 6. Messages and redirects
// ===========================================================================
/*
 * flash()
 * Stores a message for the next page. It is shown once and then removed.
 */
function flash($type, $message)
{
    $_SESSION['flash'] = array(
        'type'    => $type,
        'message' => $message,
    );
}

/*
 * redirect()
 * Sends the browser to another page and stops the current script.
 * This is the second half of the Post/Redirect/Get pattern.
 */
function redirect($location)
{
    header('Location: ' . $location);
    exit;
}
