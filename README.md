## My system: LitratoLumina (Event Photo Gallery)

**Developer:** Michael Partidas (BSIT-3B)

### The problem in my own words
The LCC publication takes photos at every school event, but all of them end up in shared drives with hundreds of files mixed together. Students can't easily find the photos they appear in. My system will organize photos by event album and tag the students in each photo, so every student can quickly see and download their own photos.

### Roles
| Role | What they can do |
| --- | --- |
| Photographer | Log in, create and manage albums assigned to them, upload photos, tag students in photos, and approve or reject tag removal requests |
| Student | Log in, browse albums and photos, open the "photos of me" page, download photos they are tagged in, and request removal of a tag on themselves |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Users | id, name, email, password (hashed), role (photographer or student) |
| Albums | id, title (event name), event_date, photographer_id |
| Photos | id, album_id, file_path, caption, uploaded_by, uploaded_at |
| Tags | id, photo_id, student_id, removal_requested (yes or no) |

### Key feature
Each student gets a "photos of me" page that lists every photo they are tagged in, with a download button. This has to be checked in PHP because the server must confirm the logged-in student can only see and download photos they are tagged in. React alone can be bypassed by calling the API directly.

### Rules (who can do what)
- Only a photographer can upload photos and tag students, and only in albums assigned to them.
- A student can view albums and their own tagged photos, but cannot upload, edit, or delete photos or albums.
- A student can request removal of a tag on themselves, but only the photographer who owns the album can approve it.
- Every PHP endpoint checks the user's role on the server before doing anything.
