/*
 * script.js
 * Book Library - browser behaviour.
 *
 * Student : Anas Ahmed Hassan
 * ID      : 2505024
 * Course  : Web Programming
 *
 * The page already works without this file: PHP prints every book, note and
 * progress bar. This file adds the faster browser features:
 *
 *   1. Live search and status filters
 *   2. Opening and closing the three form dialogs
 *   3. Filling the edit form and the note form from a card
 *   4. Reopening a dialog after a server-side validation error
 *   5. The one-time message
 *
 * References:
 *   JavaScript basics ....... lectures 5 and 6
 *   DOM and events .......... lecture 8
 *   Browser documentation ... W3Schools JavaScript and DOM tutorials
 */

// ===========================================================================
// 1. Find the page elements once
// ===========================================================================
// Cache all card nodes up front; filtering just toggles their `hidden` property.
var cards = document.querySelectorAll('.book-card');

// Toolbar controls
var searchInput = document.getElementById('searchInput');
var clearSearch = document.getElementById('clearSearch');
var resultCount = document.getElementById('resultCount');
var resetFilters = document.getElementById('resetFilters');
var emptyResults = document.getElementById('emptyResults');
var filterChips = document.querySelectorAll('.filter-chips .chip');

// Current filter state
var activeStatus = 'all';

// ===========================================================================
// 2. Live search and status filters
// ===========================================================================
/*
 * applyFilters()
 * Runs after every keystroke and every chip click. A card is visible only
 * when it matches both the search text and the selected status.
 *
 * Uses data-* attributes on each .book-card so no extra DOM queries needed.
 * Runs in O(n) where n = number of books (typically < 100).
 */
function applyFilters() {
    // Read the search text once: trim spaces and compare without case.
    var query = '';
    // Number of cards that match both the text and the status.
    var visible = 0;
    var i;

    if (searchInput) {
        query = searchInput.value.trim().toLowerCase();
    }

    for (i = 0; i < cards.length; i++) {
        var card = cards[i];
        // data-title and data-author are set by PHP when rendering the card
        var title = (card.getAttribute('data-title') || '').toLowerCase();
        var author = (card.getAttribute('data-author') || '').toLowerCase();
        var status = card.getAttribute('data-status') || '';

        // Text match: empty query matches everything; otherwise check title OR author
        var matchesText = query === '' ||
                          title.indexOf(query) !== -1 ||
                          author.indexOf(query) !== -1;
        // Status match: 'all' matches everything; otherwise exact status equality
        var matchesStatus = activeStatus === 'all' || status === activeStatus;

        if (matchesText && matchesStatus) {
            card.hidden = false;
            visible++;
        } else {
            card.hidden = true;
        }
    }

    // Update the "Showing X of Y books" line.
    if (resultCount) {
        var bookWord = cards.length === 1 ? 'book' : 'books';
        resultCount.textContent = 'Showing ' + visible + ' of ' +
            cards.length + ' ' + bookWord;
    }

    // Show the empty state only when the library has cards but none match.
    if (emptyResults) {
        if (cards.length > 0 && visible === 0) {
            emptyResults.hidden = false;
        } else {
            emptyResults.hidden = true;
        }
    }

    // A filter is active when there is text or a status other than "all".
    var filtering = query !== '' || activeStatus !== 'all';

    // The "Clear filters" button appears only while a filter is active.
    if (resetFilters) {
        resetFilters.hidden = !filtering;
    }

    if (clearSearch) {
        clearSearch.hidden = query === '';
    }
}

/*
 * setStatusFilter()
 * Marks one chip as active and removes the active style from the others.
 * Also updates aria-pressed for accessibility.
 */
function setStatusFilter(status) {
    var i;

    // Remember the choice; applyFilters() reads this variable next.
    activeStatus = status;

    for (i = 0; i < filterChips.length; i++) {
        var chip = filterChips[i];
        var isActive = chip.getAttribute('data-filter') === status;

        if (isActive) {
            // Visually mark the chosen chip and tell assistive technology.
            chip.classList.add('is-active');
            chip.setAttribute('aria-pressed', 'true');
        } else {
            // Every other chip returns to its normal state.
            chip.classList.remove('is-active');
            chip.setAttribute('aria-pressed', 'false');
        }
    }

    // Refresh the cards after the chip state has changed.
    applyFilters();
}

/*
 * resetAllFilters()
 * Clears the search box and returns to the "All" status.
 * Focuses the search input so the reader can immediately type a new query.
 */
function resetAllFilters() {
    if (searchInput) {
        searchInput.value = '';
    }

    // Returning to "all" also calls applyFilters().
    setStatusFilter('all');

    // Put the cursor back in the search box for the next query.
    if (searchInput) {
        searchInput.focus();
    }
}

// Search while typing.
if (searchInput) {
    searchInput.addEventListener('input', applyFilters);
}

// The small x inside the search box.
if (clearSearch) {
    clearSearch.addEventListener('click', function () {
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
        applyFilters();
    });
}

// One listener for each status chip.
for (var chipIndex = 0; chipIndex < filterChips.length; chipIndex++) {
    filterChips[chipIndex].addEventListener('click', function () {
        setStatusFilter(this.getAttribute('data-filter') || 'all');
    });
}

// The two "clear filters" buttons (one in toolbar, one in empty state).
if (resetFilters) {
    resetFilters.addEventListener('click', resetAllFilters);
}

// Every reset button uses the same handler (toolbar and empty state).
var resetButtons = document.querySelectorAll('[data-reset-filters]');
for (var resetIndex = 0; resetIndex < resetButtons.length; resetIndex++) {
    resetButtons[resetIndex].addEventListener('click', resetAllFilters);
}

// ===========================================================================
// 3. Dialog management
// ===========================================================================
// The forms are never intercepted here: they submit normally and PHP
// redirects back, so the page still works if this script fails to load.
// The three native <dialog> elements.
var addDialog = document.getElementById('addBookDialog');
var editDialog = document.getElementById('editBookDialog');
var noteDialog = document.getElementById('noteDialog');

// The three form elements inside the dialogs.
var addForm = document.getElementById('addBookForm');
var editForm = document.getElementById('editBookForm');
var noteForm = document.getElementById('noteForm');

// Add form fields
var addTitle = document.getElementById('addTitle');
var addAuthor = document.getElementById('addAuthor');
var addStatus = document.getElementById('addStatus');
var addCurrentPage = document.getElementById('addCurrentPage');

// Edit form fields
var editBookId = document.getElementById('editBookId');
var editTitle = document.getElementById('editTitle');
var editAuthor = document.getElementById('editAuthor');
var editTotal = document.getElementById('editTotalPages');
var editCurrent = document.getElementById('editCurrentPage');
var editStatus = document.getElementById('editStatus');
var editStartDate = document.getElementById('editStartDate');

// Note form fields
var noteBookId = document.getElementById('noteBookId');
var noteBookTitle = document.getElementById('noteBookTitle');
var noteText = document.getElementById('noteText');
var noteCounter = document.getElementById('noteCounter');

// Array for shared dialog behaviour (close on backdrop click, etc.)
var allDialogs = [addDialog, editDialog, noteDialog];

/*
 * openDialog()
 * Opens a native modal dialog and moves the cursor to a chosen field.
 * Uses showModal() for true modal behaviour (backdrop, Escape to close).
 * Falls back to the `open` attribute for very old browsers.
 */
function openDialog(dialog, focusTarget) {
    if (!dialog) {
        return;
    }

    if (typeof dialog.showModal === 'function') {
        // Guard against calling showModal() on a dialog that is already open.
        if (!dialog.open) {
            dialog.showModal();
        }
    } else {
        // Very old browsers: at least show the dialog as a normal box.
        dialog.setAttribute('open', 'open');
    }

    // has-dialog on <body> disables page scroll via CSS
    document.body.classList.add('has-dialog');

    if (focusTarget) {
        focusTarget.focus();

        // Select the text in text inputs for quick replacement
        if (focusTarget.tagName === 'INPUT' &&
            typeof focusTarget.select === 'function') {
            focusTarget.select();
        }
    }
}

/*
 * closeDialog()
 * Closes the dialog and unlocks page scrolling.
 * Uses close() for native dialogs; falls back to removing `open`.
 */
function closeDialog(dialog) {
    if (!dialog) {
        return;
    }

    if (typeof dialog.close === 'function' && dialog.open) {
        // Native path: the browser also restores focus to the trigger.
        dialog.close();
    } else {
        // Fallback for browsers without the dialog API.
        dialog.removeAttribute('open');
    }

    // Always unlock page scrolling, whichever path was used.
    document.body.classList.remove('has-dialog');
}

// Common behaviour for the three dialogs.
// IIFE captures each dialog so the event handlers reference the right one.
for (var dialogIndex = 0; dialogIndex < allDialogs.length; dialogIndex++) {
    (function (dialog) {
        if (!dialog) {
            return;
        }

        // Ensure has-dialog is removed even if closed via Escape or form submit
        dialog.addEventListener('close', function () {
            document.body.classList.remove('has-dialog');
        });

        // Clicking the dark backdrop area around the box closes the dialog.
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                closeDialog(dialog);
            }
        });
    })(allDialogs[dialogIndex]);
}

// Every element with data-close-dialog closes its parent dialog.
// Cancel buttons and the X in each dialog header share this handler.
var closeButtons = document.querySelectorAll('[data-close-dialog]');
for (var closeIndex = 0; closeIndex < closeButtons.length; closeIndex++) {
    closeButtons[closeIndex].addEventListener('click', function () {
        // closest() finds the dialog that contains the clicked button.
        closeDialog(this.closest('dialog'));
    });
}

// ===========================================================================
// 4. Add form
// ===========================================================================
/*
 * resetAddForm()
 * Returns the add form to its first state.
 * Resets all fields and sets defaults for status and current page.
 */
function resetAddForm() {
    if (!addForm) {
        return;
    }

    // Clear every field, then put back the two starting defaults.
    addForm.reset();

    if (addStatus) {
        addStatus.value = 'not_started';
    }
    if (addCurrentPage) {
        addCurrentPage.value = '0';
    }
}

/*
 * openAddDialog()
 * "reset" is true for a normal click; false when PHP has reopened the
 * dialog after a validation error because the typed values must stay.
 * When resetting, also clears any browser validation state.
 */
function openAddDialog(reset) {
    if (reset) {
        resetAddForm();
    }

    openDialog(addDialog, addTitle);
}

// Three buttons can open the add dialog: header, hero, and empty-library
var addButtons = document.querySelectorAll('[data-open-add]');
for (var addIndex = 0; addIndex < addButtons.length; addIndex++) {
    addButtons[addIndex].addEventListener('click', function () {
        openAddDialog(true);
    });
}

// ===========================================================================
// 5. Edit form
// ===========================================================================
/*
 * fillEditForm()
 * Copies the values in a card's data attributes into the edit form.
 * All data-* attributes are set by PHP when rendering the card.
 */
function fillEditForm(card) {
    if (!card || !editForm) {
        return;
    }

    // Each data-* attribute maps to one input in the edit dialog.
    if (editBookId) { editBookId.value = card.getAttribute('data-book-id') || ''; }
    if (editTitle) { editTitle.value = card.getAttribute('data-title') || ''; }
    if (editAuthor) { editAuthor.value = card.getAttribute('data-author') || ''; }
    if (editTotal) { editTotal.value = card.getAttribute('data-total-pages') || ''; }
    if (editCurrent) { editCurrent.value = card.getAttribute('data-current-page') || '0'; }
    if (editStatus) { editStatus.value = card.getAttribute('data-status') || 'not_started'; }
    if (editStartDate) { editStartDate.value = card.getAttribute('data-start-date') || ''; }
}

/*
 * openEditForCard()
 * Fills the form, then opens the edit dialog.
 * Focuses the title field so the reader can start typing immediately.
 */
function openEditForCard(card) {
    fillEditForm(card);
    openDialog(editDialog, editTitle);
}

// One listener for each card's Edit button.
var editButtons = document.querySelectorAll('[data-edit-book]');
for (var editIndex = 0; editIndex < editButtons.length; editIndex++) {
    editButtons[editIndex].addEventListener('click', function () {
        openEditForCard(this.closest('.book-card'));
    });
}

// ===========================================================================
// 6. Note form
// ===========================================================================
/*
 * updateNoteCounter()
 * Shows how many of the 1,000 characters are used.
 * Called on input so the count updates live while typing.
 */
function updateNoteCounter() {
    if (noteCounter && noteText) {
        noteCounter.textContent = String(noteText.value.length);
    }
}

/*
 * openNoteForCard()
 * Sets the hidden book id and the visible title in the note dialog.
 * keepDraft = true when reopening after a server validation error.
 */
function openNoteForCard(card, keepDraft) {
    if (!card) {
        return;
    }

    // The id and title were written into the card by PHP.
    var id = card.getAttribute('data-book-id') || '';
    var title = card.getAttribute('data-title') || 'this book';

    if (noteBookId) { noteBookId.value = id; }
    if (noteBookTitle) { noteBookTitle.textContent = '“' + title + '”'; }

    if (noteText) {
        // A normal click starts with an empty box; an error keeps the draft.
        if (!keepDraft) {
            noteText.value = '';
        }
        updateNoteCounter();
    }

    openDialog(noteDialog, noteText);
}

// Every card's "Add note" button opens the dialog for that card.
var noteButtons = document.querySelectorAll('[data-add-note]');
for (var noteIndex = 0; noteIndex < noteButtons.length; noteIndex++) {
    noteButtons[noteIndex].addEventListener('click', function () {
        openNoteForCard(this.closest('.book-card'), false);
    });
}

// Validate the note while the reader types.
// Uses setCustomValidity so the browser shows its own message on submit.
if (noteText) {
    noteText.addEventListener('input', function () {
        updateNoteCounter();

        if (noteText.value.trim() === '') {
            noteText.setCustomValidity('Write something before saving the note.');
        } else {
            noteText.setCustomValidity('');
        }
    });
}

// ===========================================================================
// 7. Reopen a dialog after a server-side validation error
// ===========================================================================
/*
 * findCardById()
 * Returns the card with a matching data-book-id, or null.
 * Used when a note validation error needs to reopen the note dialog
 * for the correct book.
 */
function findCardById(id) {
    // A linear search is fine: the page only shows a handful of cards.
    for (var i = 0; i < cards.length; i++) {
        if (cards[i].getAttribute('data-book-id') === String(id)) {
            return cards[i];
        }
    }

    return null;
}

// PHP sets data-open and data-open-id on <body> when redirecting back
// after a validation error. This code reads them and reopens the right dialog.
var openModal = document.body.getAttribute('data-open') || '';
var openId = document.body.getAttribute('data-open-id') || '';

if (openModal === 'add' && addDialog) {
    // false = don't reset; keep the values PHP put in the form
    openAddDialog(false);
} else if (openModal === 'edit' && editDialog) {
    // PHP has already filled the edit fields with the typed values.
    openDialog(editDialog, editTitle);
} else if (openModal === 'note' && openId !== '') {
    var noteCard = findCardById(openId);
    if (noteCard) {
        // true = keep the draft text the reader typed
        openNoteForCard(noteCard, true);
    }
}

// ===========================================================================
// 8. The one-time message
// ===========================================================================
// The toast is rendered by PHP only when a flash message exists.
// This just adds the dismiss behaviour.
var toast = document.querySelector('[data-toast]');

if (toast) {
    var toastClose = toast.querySelector('[data-dismiss-toast]');

    if (toastClose) {
        toastClose.addEventListener('click', function () {
            // Removing the node hides the message; no server call is needed.
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        });
    }
}

// ===========================================================================
// 9. Initial view
// ===========================================================================
// Run once on page load so the UI matches the current state.
updateNoteCounter();
applyFilters();
