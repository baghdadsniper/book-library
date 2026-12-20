# Book Library — social media kit

Screenshots captured on 20 December 2026 from the local XAMPP build (PHP 8 + MySQL). Card images are in `cards/` in this kit and in `docs/assets/social/` in the GitHub repository.

## LinkedIn

Book Library is a personal reading tracker built with PHP 8 and MySQL: books, reading progress, status and notes in one small application.

Every card shows pages read against total pages, the percent complete and pages left, calculated from the database. The collection can be searched by title or author and filtered by status without a page reload, while the result count and empty state update live. Notes are rows in a separate table linked to their book by a foreign key with ON DELETE CASCADE, so deleting a book removes its notes. Two CHECK constraints keep total_pages above zero and stop current_page from exceeding total_pages, and every write uses a PDO prepared statement.

This was my individual Web Programming project at Alexandria National University.

Screenshots and report: https://baghdadsniper.github.io/book-library/

#PHP #MySQL #WebDevelopment #BookTracker #StudentProject

## Facebook

Book Library is a small reading tracker I built with PHP 8 and MySQL. It keeps books with progress bars, page counts and reading statuses, lets you search by title or author and filter by status without reloading the page, and stores a note list with each book. Deleting a book removes its notes through ON DELETE CASCADE, and CHECK constraints keep the page numbers valid.

See the screenshots and report: https://baghdadsniper.github.io/book-library/

#PHP #MySQL #StudentProject

## Carousel

Upload the five 1080 × 1080 slides in this order:

1. `carousel-01-cover-1080x1080.png` — Cover: Book Library, "Books, progress and notes on one quiet page", with the collection.
2. `carousel-02-feature-1-1080x1080.png` — Feature 1: Your shelf at a glance, with the collection cards, progress bars and notes.
3. `carousel-03-feature-2-1080x1080.png` — Feature 2: Search and filter as you type, with the search results for Clean.
4. `carousel-04-feature-3-1080x1080.png` — Feature 3: Notes stay with the book, with the notes shown inside each book card.
5. `carousel-05-closing-1080x1080.png` — Closing: Built with PHP 8, PDO and MySQL, the stack and the repository address.

## Alt text

- linkedin-1200x627.png: Book Library LinkedIn card: the headline A personal reading tracker that stays out of your way, three facts about the collection and PDO queries, and book cards with progress bars and notes.
- facebook-1200x630.png: Book Library Facebook card: the headline A personal reading tracker that stays out of your way, three facts about the collection and PDO queries, and book cards with progress bars and notes.
- carousel-01-cover-1080x1080.png: Book Library carousel cover: the title Book Library in large serif type above the collection page with status chips, book cards, progress bars and notes.
- carousel-02-feature-1-1080x1080.png: Book Library feature slide: Your shelf at a glance, beside the collection page showing Deep Work at 52% and Sapiens at 63% with pages read and pages left.
- carousel-03-feature-2-1080x1080.png: Book Library feature slide: Search and filter as you type, beside the search results for Clean showing one matching book, Clean Code, and a count of 1 of 8 books.
- carousel-04-feature-3-1080x1080.png: Book Library feature slide: Notes stay with the book, beside the collection scrolled to the dated notes listed inside the Deep Work and Sapiens cards.
- carousel-05-closing-1080x1080.png: Book Library closing slide: Built with PHP 8, PDO and MySQL, a four-item stack list, the GitHub repository address baghdadsniper/book-library and source code and project report.
