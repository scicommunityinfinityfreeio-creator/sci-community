# SCI Community – ICT907 Capstone (Week 4 build start)

Main project folder set up by Harjinder Singh (Project Manager / DevOps) so every member can start building on their own laptop.

## Stack
- PHP 8 + MySQL, run locally with XAMPP (Apache, MySQL, phpMyAdmin)
- Bootstrap 5 for page layouts
- Trello for tasks

## Folder layout (inside `htdocs/scicommunity`)
```
/          index.php (status page), db.php, config.sample.php
/auth      Amit – login, register, roles, sessions, audit log
/pages     Madan – homepage and layouts; Komal – page designs (HTML/CSS)
/sql       Prakash – tables and sample data; Amit – security tables
/docs      proposal parts and notes
```

## Run it on your laptop
1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy this folder into `C:\xampp\htdocs\scicommunity`.
3. Open `http://localhost/phpmyadmin` and create a database called `scicommunity`.
4. Copy `config.sample.php` to `config.php` (the XAMPP defaults already work: user `root`, no password).
5. Open `http://localhost/scicommunity/` – the status page should show **Database: connected**.

## How we combine our work
- Each member builds and tests their part on their own laptop in the folder named above.
- When a part works, send the folder to Harjinder (group chat or USB); Harjinder adds it to the main project folder and checks the status page again.
- Move your Trello card and attach a screenshot when your part is added.
- For class demos we run the project from Harjinder's laptop at `http://localhost/scicommunity/`.
