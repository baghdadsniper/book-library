# Book Library — A personal reading tracker

**Anas Ahmed Hassan · ID 2505024 · Web Programming individual project**
**Alexandria National University**

- **Showcase:** <https://baghdadsniper.github.io/book-library/>
- **Project report:** [`report/report.pdf`](report/report.pdf) (32 pages)
- **Social kit:** [`SOCIAL.md`](SOCIAL.md)

Book Library is a small reading tracker built with PHP 8 and MySQL. It keeps a shelf of books with their reading progress, status and notes in one quiet page: each book is a card with its author, a progress bar, pages read against total pages, pages left, a reading status and any notes saved on it. Search, status filters and the add, edit and note dialogs all run in the browser without a page reload, while every write goes through PDO prepared statements to the database.

## Features

- **Your shelf at a glance** — every book is a card with its author, catalogue number, progress bar, percent complete, pages left, status, start date and notes, calculated from the database.
- **Live search and status filters** — filter by title or author as you type, or by status (All, Reading, Not Started, On Hold, Completed) with live counts. The result count and empty state update without a page reload.
- **Add and edit books** — modal dialogs for adding a book (title, author, total pages, current page, optional start date, status) and editing it; the server validates every field.
- **Notes stay with the book** — add a note to any book and revisit it in place under the book's card with its date.
- **Safe deletes** — deleting a book asks for browser confirmation, submits with POST, is validated again on the server, and removes the book's notes through `ON DELETE CASCADE`.

## Stack

- PHP 8 with PDO prepared statements (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false`)
- MySQL / MariaDB (InnoDB, utf8mb4)
- HTML, CSS and vanilla JavaScript — no framework, no build step
- XAMPP for local development

## Run locally

GitHub Pages hosts only the static showcase in `docs/`. To run the application itself:

1. Start Apache and MySQL in XAMPP.
2. Copy `index.php`, `add_book.php`, `add_note.php`, `update_book.php`, `delete_book.php`, `db.php`, `css/` and `js/` into `htdocs/book-library/`.
3. Import `database.sql` in phpMyAdmin, or from the command line:

   ```bash
   mysql -u root < database.sql
   ```

   It creates the `book_library` database, both tables and the sample data (8 books and 8 notes).
4. Open <http://localhost/book-library/>. There is no sign-in; the collection opens straight away.

`db.php` defaults to the normal XAMPP values (`localhost`, database `book_library`, user `root`, empty password). Edit the constants at the top of `db.php` if your credentials differ.

## Database schema

Two InnoDB tables in utf8mb4:

- **`books`** — `id`, `title`, `author`, `total_pages`, `current_page` (default 0), `start_date` (nullable), `status` (`ENUM('not_started','reading','completed','on_hold')`), `created_at`, `updated_at`.
  - `chk_books_total_pages` checks `total_pages > 0`.
  - `chk_books_current_page` checks `current_page <= total_pages`.
  - Indexes on `status`, `updated_at` and `title`.
- **`notes`** — `id`, `book_id`, `note_text`, `created_at`.
  - `fk_notes_book` links `book_id` to `books.id` with `ON DELETE CASCADE` and `ON UPDATE CASCADE`.
  - Indexes on `book_id` and `created_at`.

Seeded data: 8 books totalling 2,569 pages with 1,132 pages read (3 reading, 2 completed, 2 not started, 1 on hold) and 8 notes.

## Repository layout

| Path | What it is |
|---|---|
| `index.php`, `add_book.php`, `update_book.php`, `delete_book.php`, `add_note.php`, `db.php` | Application source |
| `css/style.css`, `js/script.js` | Styles and client-side behaviour |
| `database.sql` | Schema and sample data |
| `report/report.pdf` | Full 32-page project report |
| `SOCIAL.md` | LinkedIn and Facebook captions, carousel order and alt text |
| `docs/` | Static GitHub Pages showcase (`index.html`, `showcase.css`, `.nojekyll`, report copy, screenshots and social cards) |

## Credits

Anas Ahmed Hassan · Web Programming individual project
Alexandria National University
