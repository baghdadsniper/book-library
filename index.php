<?php
/*
 * index.php
 * Book Library - the main page.
 *
 * Student : Anas Ahmed Hassan
 * ID      : 2505024
 * Course  : Web Programming
 *
 * This page reads the books and notes from MySQL, calculates the reading
 * statistics and prints the library. Every change is sent to its own small
 * PHP handler file and then redirected back to this page.
 *
 * References:
 *   HTML structure ....... lectures 2, 3 and 7
 *   CSS .................. lectures 4 and 5
 *   JavaScript ........... lectures 5, 6 and 8
 *   PHP .................. lectures 9 and 10
 */

require_once 'db.php';

// ===========================================================================
// 1. Read one-time values from the session (flash messages + form repopulation)
// ===========================================================================
// A handler can send us back here after an error. These values reopen the
// correct dialog and refill the form with what the reader had typed.
// We read them once, then immediately unset so they don't persist across refreshes.
$flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
unset($_SESSION['flash']);

$form = isset($_SESSION['form']) ? $_SESSION['form'] : array();
unset($_SESSION['form']);

// Which dialog (if any) should be shown: 'add', 'edit', 'note', or ''.
$openModal = isset($form['open']) ? $form['open'] : '';
// For 'edit' and 'note', the book ID that the dialog belongs to.
$openId    = isset($form['id']) ? (int) $form['id'] : 0;
// The raw field values the reader typed (kept after a validation error).
$old       = isset($form['old']) ? $form['old'] : array();
// The note textarea draft (kept when the note is too long or empty).
$noteDraft = isset($form['draft']) ? $form['draft'] : '';

// Split the $old array so the add and edit forms each get their own values.
$addOld  = $openModal === 'add' ? $old : array();
$editOld = $openModal === 'edit' ? $old : array();

// ===========================================================================
// 2. Read the books and notes from the database
// ===========================================================================
// status_options() in db.php lists the four statuses used by the form selects
// and by status_label() on the cards.
$books       = array();
$allNotes    = array();
$notesByBook = array();
$dbError     = '';

// Statistics counters displayed in the strip between hero and library.
$stats = array(
    'books'     => 0,
    'reading'   => 0,
    'completed' => 0,
    'notes'     => 0,
    'pages'     => 0,
);

// Per-status counts shown on the filter chips.
$statusCounts = array(
    'all'         => 0,
    'not_started' => 0,
    'reading'     => 0,
    'completed'   => 0,
    'on_hold'     => 0,
);

try {
    // db() returns the shared PDO handle; the first call opens the connection.
    $pdo = db();

    // Newest updated books first, so an edited book moves to the top.
    // Secondary sort by id DESC keeps the order stable for equal timestamps.
    $books = $pdo->query(
        'SELECT * FROM books ORDER BY updated_at DESC, id DESC'
    )->fetchAll();

    // Read all notes in one query (newest first) instead of N+1 queries.
    $allNotes = $pdo->query(
        'SELECT * FROM notes ORDER BY created_at DESC, id DESC'
    )->fetchAll();

    // Group the notes by book id: $notesByBook[3] contains book 3's notes.
    // This lets us render all notes for a card with a single foreach.
    foreach ($allNotes as $note) {
        $notesByBook[(int) $note['book_id']][] = $note;
    }

    // Count the books, pages and statuses for the statistics strip.
    // We also fill $statusCounts so the filter chips show live numbers.
    foreach ($books as $book) {
        // safe_status() ensures only the four enum values are used.
        $bookStatus = safe_status($book['status']);

        // One more book; add its current page to the pages-turned total.
        $stats['books']++;
        $stats['pages'] = $stats['pages'] + (int) $book['current_page'];

        // Count the book once for "all" and once for its own status chip.
        $statusCounts['all']++;
        $statusCounts[$bookStatus]++;

        // Only reading and completed have their own statistics card.
        if ($bookStatus === 'reading') {
            $stats['reading']++;
        } elseif ($bookStatus === 'completed') {
            $stats['completed']++;
        }
    }

    // Every note belongs to one book, so the total is simply the row count.
    $stats['notes'] = count($allNotes);
} catch (PDOException $exception) {
    // Do not show the raw database error to the reader.
    error_log('Library query failed: ' . $exception->getMessage());
    $dbError = 'The library could not connect to the database. '
             . 'Import database.sql and check the settings in db.php.';
}

// The try/catch above ensures the page still renders (with a notice)
// even if the database is temporarily unavailable.

// ===========================================================================
// 3. Values used by the page template (pre-computed for cleaner HTML)
// ===========================================================================
// The reading-summary shelf shows up to nine spines.
$shelfBooks = array_slice($books, 0, 9);

// The browser tab title; the same value is printed in <title> below.
$pageTitle = 'Book Library — A personal reading room';

// Values for the add form, kept after a validation error.
// Using short variable names in the template keeps the HTML readable.
$addTitleValue   = isset($addOld['title']) ? $addOld['title'] : '';
$addAuthorValue  = isset($addOld['author']) ? $addOld['author'] : '';
$addTotalValue   = isset($addOld['total_pages']) ? $addOld['total_pages'] : '';
$addCurrentValue = isset($addOld['current_page']) ? $addOld['current_page'] : '0';
$addStartValue   = isset($addOld['start_date']) ? $addOld['start_date'] : '';
$addStatusValue  = isset($addOld['status']) ? $addOld['status'] : 'not_started';

// Values for the edit form. PHP fills them so the dialog can reopen with
// the typed values after a validation error.
$editTitleValue   = isset($editOld['title']) ? $editOld['title'] : '';
$editAuthorValue  = isset($editOld['author']) ? $editOld['author'] : '';
$editTotalValue   = isset($editOld['total_pages']) ? $editOld['total_pages'] : '';
$editCurrentValue = isset($editOld['current_page']) ? $editOld['current_page'] : '0';
$editStartValue   = isset($editOld['start_date']) ? $editOld['start_date'] : '';
$editStatusValue  = isset($editOld['status']) ? $editOld['status'] : 'not_started';

// Pre-computing these here avoids inline PHP logic inside the HTML,
// which keeps the template readable and matches lecture 2/3 separation.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php /* The head holds information about the page, not visible content. */ ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Book Library — a personal reading tracker for books, progress and notes.">
    <title><?php echo e($pageTitle); ?></title>

    <?php /* The external CSS file holds all of the presentation rules. */ ?>
    <link rel="stylesheet" href="css/style.css">
</head>

<?php /* script.js reads these two attributes on load. PHP writes the dialog
         name and book id here after a validation error, so the correct form
         can reopen without another database query. */ ?>
<body class="page"
      data-open="<?php echo e($openModal); ?>"
      data-open-id="<?php echo $openId > 0 ? $openId : ''; ?>">

    <?php /* ==================================================================
             FLASH MESSAGE
             A one-time success or error message after a redirect.
             The `data-toast` attribute lets JavaScript find and dismiss it.
             ================================================================== */ ?>
    <?php if ($flash): ?>
        <div class="toast toast--<?php echo e($flash['type']); ?>" role="status" aria-live="polite" data-toast>
            <span class="toast__icon" aria-hidden="true">
                <?php if ($flash['type'] === 'success'): ?>
                    <!-- Checkmark icon -->
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
                <?php else: ?>
                    <!-- Alert circle icon -->
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.2"/></svg>
                <?php endif; ?>
            </span>
            <p class="toast__message"><?php echo e($flash['message']); ?></p>
            <button type="button" class="toast__close" data-dismiss-toast aria-label="Dismiss notification">&times;</button>
        </div>
    <?php endif; ?>

    <?php /* ==================================================================
             SITE HEADER
             The logo and the two main navigation actions.
             ================================================================== */ ?>
    <header class="site-header">
        <div class="container header-inner">
            <?php /* The brand is a link back to the library; the icon is decorative. */ ?>
            <a class="brand" href="index.php" aria-label="Book Library home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">
                        <path d="M4 7.5h9a3 3 0 0 1 3 3V27a3 3 0 0 0-3-3H4z"/>
                        <path d="M28 7.5h-9a3 3 0 0 0-3 3V27a3 3 0 0 1 3-3h9z"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <span class="brand-title">Book Library</span>
                    <span class="brand-sub">The reading room</span>
                </span>
            </a>

            <?php /* Two actions: jump to the cards, or open the add-book dialog. */ ?>
            <nav class="header-nav" aria-label="Primary navigation">
                <a class="nav-link" href="#library">Collection</a>
                <?php /* data-open-add is the hook used by script.js. */ ?>
                <button type="button" class="btn btn--primary btn--small" data-open-add>
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Add a book
                </button>
            </nav>
        </div>
    </header>

    <main>
        <?php /* ==============================================================
                 HERO
                 Introduction text and the dark reading summary card.
                 ============================================================== */ ?>
        <section class="hero" aria-labelledby="heroTitle">
            <div class="container hero-grid">
                <?php /* Left column: the headline, introduction and two calls to action. */ ?>
                <div class="hero-copy">
                    <p class="eyebrow"><span class="eyebrow-line" aria-hidden="true"></span> A personal library · 2026</p>
                    <?php /* <br> forces the two-line headline used in the design. */ ?>
                    <h1 id="heroTitle">Your reading life,<br><em>in one place.</em></h1>
                    <p class="hero-lede">
                        A quiet home for the books you are reading, the ones you have finished,
                        and every thought worth keeping. Track each page, one book at a time.
                    </p>
                    <?php /* Primary action opens the dialog; the text link scrolls to the grid. */ ?>
                    <div class="hero-actions">
                        <button type="button" class="btn btn--primary" data-open-add>
                            Add a book
                            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                        <a class="text-link" href="#library">
                            Browse the collection
                            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>
                        </a>
                    </div>
                </div>

                <?php /* Reading summary: pages turned and two small totals. */ ?>
                <aside class="reading-card" aria-label="Reading summary">
                    <?php /* Small header row: the card title and the current year. */ ?>
                    <div class="reading-card__top">
                        <span>Reading log</span>
                        <span><?php echo date('Y'); ?></span>
                    </div>
                    <?php /* The large number is the sum of every book's current page. */ ?>
                    <p class="reading-card__number"><?php echo number_format($stats['pages']); ?></p>
                    <p class="reading-card__label">pages turned so far</p>

                    <?php
                    /*
                     * The shelf is drawn as inline SVG (HTML5, lecture 7).
                     * Each book becomes one rectangle. The height and colour
                     * still follow the book's id and status.
                     *
                     * Layout math (done in PHP so the SVG stays clean):
                     * - shelfWidth / Baseline: SVG viewBox is 260x80, baseline at 70px from top.
                     * - spineWidth / Gap: each spine is 14px wide with 5px gaps.
                     * - spineTotal: total width of all spines + gaps combined.
                     * - spineStartX: centers the row horizontally in the 260px viewBox.
                     * - spineColours: maps each status to its brand colour.
                     * - spineHeight: pseudo-random but deterministic (based on book id).
                     * - spineY: distance up from baseline so spines grow upward.
                     * - The <line> at the end draws the shelf base.
                     */
                    $shelfWidth     = 260;
                    $shelfBaseline  = 70;
                    $spineWidth     = 14;
                    $spineGap       = 5;
                    $spineCount     = count($shelfBooks);
                    $spineTotal     = ($spineCount * $spineWidth)
                                    + (($spineCount - 1) * $spineGap);
                    $spineStartX    = ($shelfWidth - $spineTotal) / 2;

                    $spineColours = array(
                        'reading'     => '#79a5c6',
                        'not_started' => '#87968c',
                        'completed'   => '#84ad93',
                        'on_hold'     => '#cfa969',
                    );
                    ?>
                    <?php /* The shelf is decorative, so it is hidden from screen readers. */ ?>
                    <div class="shelf" aria-hidden="true">
                        <svg class="shelf__svg" viewBox="0 0 260 80" preserveAspectRatio="xMidYMax meet" focusable="false">
                            <?php foreach ($shelfBooks as $shelfIndex => $shelfBook): ?>
                                <?php
                                // Determine the colour from the book's status.
                                $spineStatus = safe_status($shelfBook['status']);
                                // Pseudo-random height based on book id (deterministic, not random()).
                                $spineHeight = 34 + (((int) $shelfBook['id'] * 11) % 28);
                                // Y is measured from top, so subtract height from baseline.
                                $spineY      = $shelfBaseline - $spineHeight;
                                // X steps across by (spineWidth + gap) for each book.
                                $spineX      = $spineStartX + ($shelfIndex * ($spineWidth + $spineGap));

                                // Default to not_started colour, override if status matches.
                                $spineColour = '#87968c';
                                if (isset($spineColours[$spineStatus])) {
                                    $spineColour = $spineColours[$spineStatus];
                                }
                                ?>
                                <!-- Book spine: rounded rectangle with subtle stroke and highlight line -->
                                <rect x="<?php echo $spineX; ?>" y="<?php echo $spineY; ?>"
                                      width="<?php echo $spineWidth; ?>" height="<?php echo $spineHeight; ?>"
                                      rx="2" fill="<?php echo e($spineColour); ?>"
                                      stroke="#000000" stroke-opacity="0.16" stroke-width="0.8"></rect>
                                <line x1="<?php echo $spineX + 3; ?>" y1="<?php echo $spineY + 12; ?>"
                                      x2="<?php echo $spineX + $spineWidth - 3; ?>" y2="<?php echo $spineY + 12; ?>"
                                      stroke="#ffffff" stroke-opacity="0.3" stroke-width="1"></line>
                            <?php endforeach; ?>
                            <line x1="4" y1="71" x2="256" y2="71"
                                  stroke="#f4efe5" stroke-opacity="0.3" stroke-width="2"></line>
                        </svg>
                    </div>

                    <?php /* Two quick totals under the shelf. */ ?>
                    <div class="reading-card__foot">
                        <span><strong><?php echo (int) $stats['reading']; ?></strong> in progress</span>
                        <span><strong><?php echo (int) $stats['completed']; ?></strong> finished</span>
                    </div>
                </aside>
            </div>
        </section>

        <?php /* ==============================================================
                 STATISTICS STRIP
                 Four totals calculated in PHP from the database rows.
                 ============================================================== */ ?>
        <section class="stats-strip" aria-label="Collection statistics">
            <div class="container stats-grid">
                <?php /* Total number of rows in the books table. */ ?>
                <div class="stat">
                    <span class="stat__number"><?php echo str_pad((string) $stats['books'], 2, '0', STR_PAD_LEFT); ?></span>
                    <span class="stat__label">Books in the collection</span>
                </div>
                <?php /* Books whose status is currently "reading". */ ?>
                <div class="stat">
                    <span class="stat__number"><?php echo str_pad((string) $stats['reading'], 2, '0', STR_PAD_LEFT); ?></span>
                    <span class="stat__label">Currently reading</span>
                </div>
                <?php /* Books that have reached the completed state. */ ?>
                <div class="stat">
                    <span class="stat__number"><?php echo str_pad((string) $stats['completed'], 2, '0', STR_PAD_LEFT); ?></span>
                    <span class="stat__label">Books finished</span>
                </div>
                <?php /* Every note in the notes table, across all books. */ ?>
                <div class="stat">
                    <span class="stat__number"><?php echo str_pad((string) $stats['notes'], 2, '0', STR_PAD_LEFT); ?></span>
                    <span class="stat__label">Notes kept</span>
                </div>
            </div>
        </section>

        <?php /* ==============================================================
                 LIBRARY
                 Search, status filters and every book card.
                 ============================================================== */ ?>
        <section class="library" id="library" aria-labelledby="libraryTitle">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-line" aria-hidden="true"></span> The collection</p>
                        <h2 id="libraryTitle">Your books</h2>
                    </div>
                    <p class="section-note">Search, filter, and keep your progress up to date.</p>
                </div>

                <?php /* A database error is shown as a friendly notice. */ ?>
                <?php if ($dbError !== ''): ?>
                    <div class="notice notice--error" role="alert">
                        <h3>Database not available</h3>
                        <p><?php echo e($dbError); ?></p>
                    </div>
                <?php endif; ?>

                <?php /* ------------------------------------------------------
                         TOOLBAR
                         The search box and the five status filter buttons.
                         ------------------------------------------------------ */ ?>
                <?php /* The toolbar holds the search field and the status chips. */ ?>
                <div class="toolbar">
                    <?php /* The label is visually hidden but still read by screen readers. */ ?>
                    <div class="search-box">
                        <svg class="search-box__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="m20 20-3.5-3.5"></path>
                        </svg>
                        <label class="visually-hidden" for="searchInput">Search books by title or author</label>
                        <input type="search" id="searchInput" class="search-box__input"
                               placeholder="Search by title or author…" autocomplete="off">
                        <button type="button" class="search-box__clear" id="clearSearch" hidden aria-label="Clear search">&times;</button>
                    </div>

                    <?php /* The five chips match the four statuses plus "all". */ ?>
                    <div class="filter-chips" role="group" aria-label="Filter books by reading status">
                        <?php /* "All" is active when the page first loads. */ ?>
                        <button type="button" class="chip chip--all is-active" data-filter="all" aria-pressed="true">
                            All <span class="chip__count"><?php echo $statusCounts['all']; ?></span>
                        </button>
                        <button type="button" class="chip chip--reading" data-filter="reading" aria-pressed="false">
                            <span class="chip__dot" aria-hidden="true"></span> Reading <span class="chip__count"><?php echo $statusCounts['reading']; ?></span>
                        </button>
                        <button type="button" class="chip chip--not_started" data-filter="not_started" aria-pressed="false">
                            <span class="chip__dot" aria-hidden="true"></span> Not started <span class="chip__count"><?php echo $statusCounts['not_started']; ?></span>
                        </button>
                        <button type="button" class="chip chip--on_hold" data-filter="on_hold" aria-pressed="false">
                            <span class="chip__dot" aria-hidden="true"></span> On hold <span class="chip__count"><?php echo $statusCounts['on_hold']; ?></span>
                        </button>
                        <button type="button" class="chip chip--completed" data-filter="completed" aria-pressed="false">
                            <span class="chip__dot" aria-hidden="true"></span> Completed <span class="chip__count"><?php echo $statusCounts['completed']; ?></span>
                        </button>
                    </div>
                </div>

                <?php /* Result count and the clear-filters button, updated by JavaScript. */ ?>
                <div class="results-line">
                    <p id="resultCount" class="result-count" aria-live="polite">
                        Showing <?php echo count($books); ?> of <?php echo count($books); ?> books
                    </p>
                    <button type="button" class="text-button" id="resetFilters" hidden>Clear filters</button>
                </div>

                <?php /* ------------------------------------------------------
                         BOOK GRID
                         PHP prints one article for every row in the books table.
                         JavaScript uses the data-* attributes to filter the cards.
                         ------------------------------------------------------ */ ?>
                <div class="book-grid" id="bookGrid">
                    <?php if (empty($books) && $dbError === ''): ?>
                        <div class="empty-library">
                            <span class="empty-library__mark" aria-hidden="true">
                                <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round">
                                    <path d="M4 7.5h9a3 3 0 0 1 3 3V27a3 3 0 0 0-3-3H4z"/>
                                    <path d="M28 7.5h-9a3 3 0 0 0-3 3V27a3 3 0 0 1 3-3h9z"/>
                                </svg>
                            </span>
                            <h3>Your shelf is waiting.</h3>
                            <p>Add the first book and start keeping track of every page.</p>
                            <button type="button" class="btn btn--primary" data-open-add>Add your first book</button>
                        </div>
                    <?php endif; ?>

                    <?php
                    // $cardIndex is only used for the "No. 01" label on each card.
                    $cardIndex = 0;
                    foreach ($books as $book):
                        $cardIndex++;

                        // Normalise the status to one of the four enum values.
                        $bookStatus = safe_status($book['status']);
                        // Progress is always computed from page counts, never stored.
                        $progress   = progress_percent($book['current_page'], $book['total_pages']);

                        // Notes for this book, grouped earlier by book_id.
                        $bookNotes = array();
                        if (isset($notesByBook[(int) $book['id']])) {
                            $bookNotes = $notesByBook[(int) $book['id']];
                        }
                        $notesCount = count($bookNotes);

                        // How many pages are still unread.
                        $pagesLeft = (int) $book['total_pages'] - (int) $book['current_page'];
                        $pagesLeft = max(0, $pagesLeft);

                        $pagesLeftText = number_format($pagesLeft) . ' pages left';
                        if ($pagesLeft === 0) {
                            $pagesLeftText = 'All pages read';
                        }

                        // Singular/plural for the note count label.
                        $noteWord = 'notes';
                        if ($notesCount === 1) {
                            $noteWord = 'note';
                        }

                        $updatedLabel = date('M j', strtotime($book['updated_at']));

                        // The start date is optional, so show a short label either way.
                        $startDateLabel = 'No start date';
                        if (!empty($book['start_date'])) {
                            $startDateLabel = 'Started ' . date('M j', strtotime($book['start_date']));
                        }
                    ?>
                        <?php /* One book card. The modifier class sets the badge and progress colour. */ ?>
                        <?php /* data-* attributes let JavaScript filter, edit, and add notes without re-querying the server */ ?>
                        <article class="book-card book-card--<?php echo e($bookStatus); ?>"
                                 data-book-id="<?php echo (int) $book['id']; ?>"
                                 data-title="<?php echo e($book['title']); ?>"
                                 data-author="<?php echo e($book['author']); ?>"
                                 data-status="<?php echo e($bookStatus); ?>"
                                 data-total-pages="<?php echo (int) $book['total_pages']; ?>"
                                 data-current-page="<?php echo (int) $book['current_page']; ?>"
                                 data-start-date="<?php echo e($book['start_date']); ?>"
                                 data-notes-count="<?php echo $notesCount; ?>">
                            <?php /* Card number and the coloured status badge. */ ?>
                            <div class="card-top">
                                <span class="card-number">No. <?php echo str_pad((string) $cardIndex, 2, '0', STR_PAD_LEFT); ?></span>
                                <span class="badge badge--<?php echo e($bookStatus); ?>">
                                    <span class="badge__dot" aria-hidden="true"></span>
                                    <?php echo e(status_label($bookStatus)); ?>
                                </span>
                            </div>

                            <?php /* Title and author come straight from the database, escaped by e(). */ ?>
                            <h3 class="book-title"><?php echo e($book['title']); ?></h3>
                            <p class="book-author">by <?php echo e($book['author']); ?></p>

                            <?php /* Page progress, optional start date and the note count. */ ?>
                            <div class="book-facts">
                                <span><strong><?php echo number_format((int) $book['current_page']); ?></strong> / <?php echo number_format((int) $book['total_pages']); ?> pages</span>
                                <span class="book-facts__dot" aria-hidden="true">·</span>
                                <span class="book-facts__start"><?php echo e($startDateLabel); ?></span>
                                <span class="book-facts__dot" aria-hidden="true">·</span>
                                <span class="book-facts__notes"><?php echo $notesCount; ?> <?php echo $noteWord; ?></span>
                            </div>

                            <?php /* The progress width is calculated in PHP and can be updated by JavaScript. */ ?>
                            <div class="progress-group">
                                <div class="progress-top">
                                    <span>Reading progress</span>
                                    <strong class="progress-value" data-progress-value><?php echo $progress; ?>%</strong>
                                </div>
                                <!-- ARIA progressbar for screen readers; width is both in style and aria-valuenow -->
                                <div class="progress-track"
                                     role="progressbar"
                                     aria-label="Reading progress for <?php echo e($book['title']); ?>"
                                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo $progress; ?>">
                                    <div class="progress-fill" data-progress-fill style="width: <?php echo $progress; ?>%;"></div>
                                </div>
                                <div class="progress-meta">
                                    <span>Updated <?php echo e($updatedLabel); ?></span>
                                    <span><?php echo e($pagesLeftText); ?></span>
                                </div>
                            </div>

                            <?php /* These buttons open the shared edit, note and delete dialogs. */ ?>
                            <div class="card-actions">
                                <?php /* Opens the edit dialog and copies this card's data into the form. */ ?>
                                <button type="button" class="action" data-edit-book>
                                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4z"/></svg>
                                    Edit
                                </button>
                                <?php /* Opens the note dialog with this book already selected. */ ?>
                                <button type="button" class="action" data-add-note>
                                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
                                    Add note
                                </button>
                                <?php /* Delete uses POST plus a browser confirm(); the server validates again. */ ?>
                                <form class="card-delete" action="delete_book.php" method="POST"
                                      onsubmit="return confirm('Delete this book and all of its notes? This cannot be undone.');">
                                    <input type="hidden" name="book_id" value="<?php echo (int) $book['id']; ?>">
                                    <button type="submit" class="action action--danger">
                                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 15H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                        Delete
                                    </button>
                                </form>
                            </div>

                            <?php /* The notes area uses a nested foreach to print this book's notes. */ ?>
                            <div class="book-notes">
                                <?php /* Heading row with the note count for this book. */ ?>
                                <div class="notes-heading">
                                    <span class="notes-heading__label">
                                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16M4 10h16M4 15h10M4 20h7"/></svg>
                                        Notes
                                    </span>
                                    <span class="notes-heading__count"><?php echo $notesCount; ?></span>
                                </div>

                                <?php if (empty($bookNotes)): ?>
                                    <?php /* Friendly invitation instead of an empty list. */ ?>
                                    <p class="notes-empty">No notes yet. Capture a thought when it matters.</p>
                                <?php else: ?>
                                    <!-- Notes are already sorted newest-first by the SQL query -->
                                    <ul class="notes-list">
                                        <?php foreach ($bookNotes as $note): ?>
                                            <li class="note">
                                                <!-- note__text uses ::before for the opening quote -->
                                                <p class="note__text"><?php echo e($note['note_text']); ?></p>
                                                <!-- <time> with datetime attribute for machine-readable date -->
                                                <time class="note__date" datetime="<?php echo e($note['created_at']); ?>">
                                                    <?php echo e(date('M j, Y', strtotime($note['created_at']))); ?>
                                                </time>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php /* Shown by JavaScript when a search or filter hides every card. */ ?>
                <div class="empty-results" id="emptyResults" hidden>
                    <span class="empty-results__mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    </span>
                    <h3>No books match that search.</h3>
                    <p>Try a different title, author, or reading status.</p>
                    <button type="button" class="text-button" data-reset-filters>Clear all filters</button>
                </div>
            </div>
        </section>
    </main>

    <?php /* ==================================================================
             FOOTER
             Project information and the two small link groups.
             ================================================================== */ ?>
    <footer class="site-footer">
        <div class="container footer-grid">
            <?php /* Short description of the project. */ ?>
            <div class="footer-brand">
                <span class="footer-brand__title">Book Library</span>
                <p>A small, private library for the books you keep.</p>
            </div>
            <?php /* Course and student details required by the brief. */ ?>
            <div class="footer-block">
                <p class="footer-block__label">Project</p>
                <p>Web Programming</p>
                <p>Anas Ahmed Hassan · 2505024</p>
            </div>
            <?php /* The technologies used to build the page. */ ?>
            <div class="footer-block">
                <p class="footer-block__label">Built with</p>
                <p>PHP · MySQL · HTML · CSS</p>
                <p>JavaScript · PDO</p>
            </div>
        </div>
        <?php /* Copyright line and the university name. */ ?>
        <div class="container footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Book Library. Made for the reading room.</p>
            <p>Alexandria National University</p>
        </div>
    </footer>

    <?php /* ==================================================================
             ADD BOOK DIALOG
             The form posts to add_book.php and returns to index.php.
             ================================================================== */ ?>
    <dialog class="modal" id="addBookDialog" aria-labelledby="addBookDialogTitle">
        <div class="modal__inner">
            <div class="modal__head">
                <div>
                    <p class="modal__eyebrow">New entry</p>
                    <h2 class="modal__title" id="addBookDialogTitle">Add a book</h2>
                </div>
                <button type="button" class="modal__close" data-close-dialog aria-label="Close add book form">&times;</button>
            </div>

            <form class="modal__form" id="addBookForm" action="add_book.php" method="POST">
                <?php /* Two-column grid; .field--full spans both columns. */ ?>
                <div class="form-grid">
                    <?php /* Title: required, trimmed and limited to 255 characters on the server too. */ ?>
                    <div class="field field--full">
                        <label class="field__label" for="addTitle">Title <span class="required" aria-hidden="true">*</span></label>
                        <input class="field__input" type="text" id="addTitle" name="title" maxlength="255" required
                               placeholder="e.g. The Creative Act" autocomplete="off"
                               value="<?php echo e($addTitleValue); ?>">
                    </div>

                    <?php /* Author: also required and limited to 255 characters. */ ?>
                    <div class="field field--full">
                        <label class="field__label" for="addAuthor">Author <span class="required" aria-hidden="true">*</span></label>
                        <input class="field__input" type="text" id="addAuthor" name="author" maxlength="255" required
                               placeholder="e.g. Rick Rubin" autocomplete="off"
                               value="<?php echo e($addAuthorValue); ?>">
                    </div>

                    <?php /* Total pages: min 1 and max 20,000, matching the server rule. */ ?>
                    <div class="field">
                        <label class="field__label" for="addTotalPages">Total pages <span class="required" aria-hidden="true">*</span></label>
                        <input class="field__input" type="number" id="addTotalPages" name="total_pages"
                               min="1" max="20000" step="1" required placeholder="432" inputmode="numeric"
                               value="<?php echo e($addTotalValue); ?>">
                    </div>

                    <?php /* Current page is optional; 0 means the book has not been started. */ ?>
                    <div class="field">
                        <label class="field__label" for="addCurrentPage">Current page</label>
                        <input class="field__input" type="number" id="addCurrentPage" name="current_page"
                               min="0" max="20000" step="1" inputmode="numeric"
                               value="<?php echo e($addCurrentValue); ?>">
                    </div>

                    <div class="field">
                        <label class="field__label" for="addStatus">Reading status <span class="required" aria-hidden="true">*</span></label>
                        <select class="field__input field__select" id="addStatus" name="status" required>
                            <!-- status_options() from db.php returns the four allowed enum values -->
                            <?php foreach (status_options() as $value => $label): ?>
                                <?php
                                $selected = '';
                                if ($value === $addStatusValue) {
                                    $selected = 'selected';
                                }
                                ?>
                                <option value="<?php echo e($value); ?>" <?php echo $selected; ?>>
                                    <?php echo e($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php /* Start date is optional; an empty value is stored as NULL. */ ?>
                    <div class="field">
                        <label class="field__label" for="addStartDate">Start date (optional)</label>
                        <input class="field__input" type="date" id="addStartDate" name="start_date"
                               value="<?php echo e($addStartValue); ?>">
                    </div>
                </div>

                <?php /* Cancel closes without posting; submit sends the form to add_book.php. */ ?>
                <div class="modal__foot">
                    <button type="button" class="btn btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn--primary">Add to library</button>
                </div>
            </form>
        </div>
    </dialog>

    <?php /* ==================================================================
             EDIT BOOK DIALOG
             JavaScript fills these fields from the card that was clicked.
             ================================================================== */ ?>
    <dialog class="modal" id="editBookDialog" aria-labelledby="editBookDialogTitle">
        <div class="modal__inner">
            <div class="modal__head">
                <div>
                    <p class="modal__eyebrow">Update entry</p>
                    <h2 class="modal__title" id="editBookDialogTitle">Edit book</h2>
                </div>
                <button type="button" class="modal__close" data-close-dialog aria-label="Close edit book form">&times;</button>
            </div>

            <form class="modal__form" id="editBookForm" action="update_book.php" method="POST">
                <?php /* The hidden id tells update_book.php which row to change. */ ?>
                <input type="hidden" id="editBookId" name="book_id" value="<?php echo $openModal === 'edit' ? $openId : ''; ?>">
                <div class="form-grid">
                    <?php /* The edit fields start empty and are filled by script.js. */ ?>
                    <div class="field field--full">
                        <label class="field__label" for="editTitle">Title <span class="required" aria-hidden="true">*</span></label>
                        <input class="field__input" type="text" id="editTitle" name="title" maxlength="255" required autocomplete="off"
                               value="<?php echo e($editTitleValue); ?>">
                    </div>

                    <?php /* Author uses the same validation rules as the add form. */ ?>
                    <div class="field field--full">
                        <label class="field__label" for="editAuthor">Author <span class="required" aria-hidden="true">*</span></label>
                        <input class="field__input" type="text" id="editAuthor" name="author" maxlength="255" required autocomplete="off"
                               value="<?php echo e($editAuthorValue); ?>">
                    </div>

                    <?php /* Total pages must stay between 1 and 20,000. */ ?>
                    <div class="field">
                        <label class="field__label" for="editTotalPages">Total pages <span class="required" aria-hidden="true">*</span></label>
                        <input class="field__input" type="number" id="editTotalPages" name="total_pages" min="1" max="20000" step="1" required inputmode="numeric"
                               value="<?php echo e($editTotalValue); ?>">
                    </div>

                    <?php /* Current page can be changed independently of the total. */ ?>
                    <div class="field">
                        <label class="field__label" for="editCurrentPage">Current page</label>
                        <input class="field__input" type="number" id="editCurrentPage" name="current_page" min="0" max="20000" step="1" inputmode="numeric"
                               value="<?php echo e($editCurrentValue); ?>">
                    </div>

                    <div class="field">
                        <label class="field__label" for="editStatus">Reading status <span class="required" aria-hidden="true">*</span></label>
                        <select class="field__input field__select" id="editStatus" name="status" required>
                            <!-- status_options() from db.php returns the four allowed enum values -->
                            <?php foreach (status_options() as $value => $label): ?>
                                <option value="<?php echo e($value); ?>" <?php echo $value === $editStatusValue ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php /* Clearing the date removes it; PHP stores NULL in that case. */ ?>
                    <div class="field">
                        <label class="field__label" for="editStartDate">Start date (optional)</label>
                        <input class="field__input" type="date" id="editStartDate" name="start_date"
                               value="<?php echo e($editStartValue); ?>">
                    </div>
                </div>

                <?php /* Submit posts every field plus the hidden id to update_book.php. */ ?>
                <div class="modal__foot">
                    <button type="button" class="btn btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn--primary">Save changes</button>
                </div>
            </form>
        </div>
    </dialog>

    <?php /* ==================================================================
             ADD NOTE DIALOG
             JavaScript fills the hidden book id from the selected card.
             ================================================================== */ ?>
    <dialog class="modal modal--note" id="noteDialog" aria-labelledby="noteDialogTitle">
        <div class="modal__inner">
            <div class="modal__head">
                <div>
                    <p class="modal__eyebrow">A thought to keep</p>
                    <h2 class="modal__title" id="noteDialogTitle">Add a note</h2>
                </div>
                <button type="button" class="modal__close" data-close-dialog aria-label="Close note form">&times;</button>
            </div>

            <form class="modal__form" id="noteForm" action="add_note.php" method="POST">
                <?php /* The sentence is updated by JavaScript to show the chosen book. */ ?>
                <!-- note-context shows which book the note belongs to; filled by JS -->
                <p class="note-context">For <strong id="noteBookTitle">this book</strong></p>
                <!-- Hidden book_id is set by openNoteForCard() in script.js -->
                <input type="hidden" id="noteBookId" name="book_id" value="">

                <?php /* One textarea per note; the server also enforces the 1,000-character limit. */ ?>
                <div class="field">
                    <label class="field__label" for="noteText">Your note <span class="required" aria-hidden="true">*</span></label>
                    <!-- maxlength=1000 enforced by browser; JS updates noteCounter on input -->
                    <textarea class="field__input field__textarea" id="noteText" name="note_text" rows="6" maxlength="1000" required
                              placeholder="A line worth remembering, an idea, a question…"><?php echo e($noteDraft); ?></textarea>
                    <?php /* Live character count; noteCounter is updated by script.js. */ ?>
                    <div class="field__meta">
                        <span>Saved with this book</span>
                        <span><span id="noteCounter">0</span> / 1000</span>
                    </div>
                </div>

                <?php /* Submit posts the hidden book_id and the textarea to add_note.php. */ ?>
                <div class="modal__foot">
                    <button type="button" class="btn btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn btn--primary">Save note</button>
                </div>
            </form>
        </div>
    </dialog>

    <?php /* The JavaScript file is loaded last so every element above exists. */ ?>
    <script src="js/script.js"></script>
</body>
</html>
