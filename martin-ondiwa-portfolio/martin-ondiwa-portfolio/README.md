# Martin Sure Ondiwa — Portfolio

A professional portfolio website with a private admin panel.

- **Front-end:** HTML5, CSS3, Bootstrap 5, Bootstrap Icons, vanilla JavaScript
- **Back-end:** PHP 8.1+ with SQLite (no database server to set up)
- **Admin panel:** add, edit, hide, feature and delete projects with simple forms, upload cover images, read contact-form messages, update your bio, photo, résumé and links. No coding needed.

---

## What's inside

```
├── index.php              Public home page (hero, about, experience, projects, skills, education, contact)
├── project.php            Individual project page
├── contact.php            Saves contact-form messages
├── viz.php                Safely serves uploaded interactive HTML charts/maps
├── 404.php                "Page not found" page
├── config.php             Settings (safe to commit, holds no secrets)
├── config.local.example.php   Template for your private setup key
├── admin/                 Your private admin panel
│   ├── setup.php          One-time: create your admin login
│   ├── login.php / logout.php
│   ├── index.php          Projects dashboard
│   ├── project-edit.php   Add / edit a project (the "fill in the blanks" form)
│   ├── messages.php       Contact-form inbox
│   └── settings.php       Bio, photo, résumé, links, password
├── includes/              PHP helpers + career content (content.php)
├── assets/                CSS, JS, images, résumé PDF, Bootstrap (bundled locally)
├── data/                  SQLite database (created automatically, never served)
├── uploads/               Images you upload from the admin panel
├── Dockerfile             For Docker hosts (Render, Railway, Fly.io…)
└── .htaccess              Apache security rules
```

---

## 1. Put it on GitHub

```bash
cd martin-ondiwa-portfolio
git init
git add .
git commit -m "Portfolio website"
git branch -M main
git remote add origin https://github.com/martinondiwa/portfolio.git
git push -u origin main
```

> **GitHub Pages cannot run PHP.** Use GitHub to store the code, then deploy to one of the PHP hosts below.

---

## 2. Deploy (pick one)

### Option A — Shared PHP hosting (easiest; e.g. Hostinger, Namecheap, InfinityFree)
1. Upload the **contents** of this folder into `public_html/` (File Manager or FTP), or connect the host's Git deploy to your repo.
2. Make sure the `data/` and `uploads/` folders are writable (permissions `755`, or `775` if needed).
3. Do step 3 below to create your admin login.

Your database and uploads live on the server and persist automatically.

### Option B — Render (free tier, Docker)
1. On render.com: **New → Web Service →** connect your GitHub repo. Render detects the `Dockerfile`.
2. Add environment variable `SETUP_KEY` = a long random phrase.
3. **Important:** Render's free disk is wiped on every redeploy. To keep your projects and uploads, add a **Persistent Disk** (paid plan) mounted at `/var/persist` and set environment variable `PERSIST_DIR=/var/persist`.

Railway and Fly.io work the same way: deploy the Dockerfile, set `SETUP_KEY`, and attach a volume with `PERSIST_DIR` pointing at it.

### Run it on your own computer
```bash
php -S localhost:8000
```
Then open <http://localhost:8000>. (Needs PHP 8.1+ with `pdo_sqlite` and `fileinfo`, which are on by default.)

---

## 3. Create your private admin login (once)

The setup page is locked until you set a secret **setup key**, so nobody else can claim your admin account.

1. Set the key, using **either**:
   - an environment variable `SETUP_KEY` on your host, **or**
   - copy `config.local.example.php` to `config.local.php` on the server and change the value. (`config.local.php` is git-ignored, so it never reaches GitHub.)
2. Visit `https://your-site/admin/setup.php`, enter the key, choose a username and a password (10+ characters).
3. Done. The setup page disables itself permanently. You can delete the key afterwards.

From then on, log in at **`https://your-site/admin/`**.

---

## 4. Adding a project (no code)

1. Go to `/admin/` and log in.
2. Click **Add a project**.
3. Fill in: title, short summary, description, category, tools, dates and links.
4. In **Showcase**, add as many pictures, dashboards and visualizations as you like (see below).
5. Click **Save project**. It is live on your site immediately.

Description formatting:
- Blank line = new paragraph
- Start a line with `- ` = bullet point
- `**text**` = **bold**

Turn off **Show on my website** to save a draft only you can preview. Turn on **Feature it** to pin a project to the top with a badge.

### Showcase: pictures, dashboards & visualizations

Each project page can show four kinds of media. Add, caption, reorder (drag) and remove them from the project form.

| Type | What to upload / paste | How it appears |
|---|---|---|
| **Pictures & charts** | JPG, PNG, WEBP or GIF: maps, plots, screenshots of dashboards, photos. Pick many at once. | Gallery grid; click to open a full-screen viewer with captions and arrow-key navigation |
| **Live dashboards, maps & videos** | A share link (see table below) | Embedded and fully interactive on the page, plus a "Full screen" button |
| **Interactive charts & maps (HTML)** | `.html` exported from Plotly, Folium, Kepler.gl, Bokeh, Altair | Embedded and interactive, run inside a security sandbox |
| **Reports & posters** | PDF | Download cards |

Pictures larger than 2400 px are shrunk automatically, so you can upload straight from your phone or a high-res export. If you don't upload a separate cover image, your first picture becomes the project's cover.

**Getting a link you can embed:**

| Tool | Where to get the link |
|---|---|
| Tableau Public | Open your viz → **Share** → copy the link |
| Power BI | **File → Embed report → Publish to web (public)** → copy the link. *This makes the report public; don't use it for private data.* |
| ArcGIS Online / StoryMaps / Dashboards | Share the item as **Public (Everyone)** → copy the URL |
| Looker Studio | **Share → Manage access → Public**, then copy the report link |
| Google Earth Engine | Publish an **App** → copy the `*.earthengine.app` URL |
| Streamlit / Hugging Face Spaces | Copy your app URL |
| YouTube / Vimeo | Copy the normal video link (good for screen recordings of a demo) |

Choose the **display size** per item: *Tall* suits most dashboards, *Wide (16:9)* suits videos and maps. Some websites refuse to be shown inside other sites; if an embed stays blank, visitors can still use **Full screen** to open it.

**Exporting interactive HTML from Python:**

```python
# Plotly
fig.write_html("lst_explorer.html", include_plotlyjs="cdn")   # "cdn" keeps the file small
# Folium
m.save("heat_map.html")
# Altair
chart.save("chart.html")
```

**Upload limits** (change them in `config.php`): 10 MB per picture, 20 MB per HTML file or PDF, about 64 MB per save. If you have many files, save in batches.

---

## 5. Updating other content

| What | Where |
|---|---|
| Bio, headline, rotating titles, email, links, "open to work" badge | Admin → **Profile & settings** |
| Profile photo, résumé PDF | Admin → **Profile & settings** (upload) |
| Project pictures, dashboards, interactive charts, PDFs | Admin → edit project → **Showcase** |
| Experience, education, training, skills, publications | `includes/content.php` (plain, commented PHP arrays) |
| Colors and fonts | `assets/css/style.css`, top `:root` block |

---

## Security built in

- Passwords hashed with `password_hash()` (bcrypt); login locks for 15 minutes after 5 failed tries
- CSRF tokens on every form, prepared SQL statements everywhere, all output escaped
- Uploads checked by real file type and size, renamed randomly, and PHP execution is disabled in `uploads/`
- Uploaded HTML visualizations are stored outside the public folder and served in a browser sandbox, so their scripts can never read your login session
- `data/`, `includes/` and config files blocked from the web
- Contact form protected by a honeypot field and a rate limit
- Admin pages are `noindex` and excluded in `robots.txt`

If your host runs **Nginx** instead of Apache, `.htaccess` is ignored. Ask the host to deny `/data/` and `/includes/`, or set the `DB_PATH` environment variable to a folder outside the web root.

---

© Martin Sure Ondiwa
