# LitratoLumina (Event Photo Gallery)

Developer: Michael Partidas (BSIT-3B), IT304 final project.

## Problem
The LCC publication photographs every school event, but the photos end up mixed together in shared drives. Students cannot find the photos they appear in. LitratoLumina organizes photos by event album and tags students in each photo, so every student can see and download their own photos.

## Roles
| Role | Can do |
|---|---|
| Photographer | Create albums, upload photos to their own albums, tag students, approve/reject tag removal requests |
| Student | Create own albums and upload photos to them, browse all albums, open "Photos of me", download photos they're tagged in, request removal of their own tag |

## Stack
React (Vite) frontend, PHP API in `api/`, MySQL (`database.sql`).

## Setup
1. Copy this folder to `htdocs/litratolumina` (XAMPP) and start Apache + MySQL.
2. Import `database.sql` in phpMyAdmin.
3. Edit DB credentials in `api/config.php` if needed.
4. Run `php api/seed.php` (or open it once in the browser, then delete it) to create demo users:
   - photographer@lcc.edu / photo123
   - student@lcc.edu / student123
5. `cd frontend`, then `npm install` and `npm run dev`, open http://localhost:5173
6. Before a pull request: `npm run build` inside `frontend/` and commit `frontend/dist`

## Server-side rules (PHP)
- Every endpoint calls `require_role()`, which re-reads the user and role from the database.
- Uploads and tagging check that the album belongs to the logged-in photographer.
- `my_photos.php` uses the session user id, never an id from the request.
- `image.php?download=1` returns 403 unless the student is tagged in that photo.
- Uploaded files live in `api/uploads/` (blocked by `.htaccess`) and are only served through `image.php`.
- Self-registration always creates a student.
