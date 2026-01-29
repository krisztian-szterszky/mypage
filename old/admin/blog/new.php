<?php
/**
 * Admin - Új Blog Bejegyzés Létrehozása
 */

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../blog/db.php';
require_once '../../blog/functions.php';

// Kategóriák lekérése
$db = new BlogDB();
$categories = $db->getCategories();

// Címkék lekérése
$conn = new PDO(
    "mysql:host=" . env('DB_HOST', 'localhost') . ";dbname=" . env('DB_NAME', 'szterszky_website') . ";charset=utf8mb4",
    env('DB_USER', 'root'),
    env('DB_PASS', ''),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$tags_sql = "SELECT * FROM blog_tags ORDER BY name ASC";
$all_tags = $conn->query($tags_sql)->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Új Blog Bejegyzés - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-container {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .form-section {
            margin-bottom: 25px;
        }

        .form-section h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            font-size: 1.1rem;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 8px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group small {
            display: block;
            color: #95a5a6;
            font-size: 0.85rem;
            margin-top: 5px;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 6px;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        #content {
            min-height: 400px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            line-height: 1.6;
        }

        .char-counter {
            text-align: right;
            font-size: 0.85rem;
            color: #95a5a6;
            margin-top: 5px;
        }

        .char-counter.warning {
            color: #e67e22;
        }

        .char-counter.error {
            color: #e74c3c;
        }

        .tag-selector {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }

        .tag-checkbox {
            display: none;
        }

        .tag-label {
            padding: 6px 14px;
            background: #ecf0f1;
            border: 2px solid #ecf0f1;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .tag-checkbox:checked + .tag-label {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }

        .tag-label:hover {
            background: #bdc3c7;
        }

        .sidebar-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        .image-preview {
            margin-top: 10px;
            max-width: 100%;
            border-radius: 6px;
            display: none;
        }

        .toolbar {
            background: #2c3e50;
            padding: 10px;
            border-radius: 6px 6px 0 0;
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .toolbar button {
            padding: 8px 12px;
            background: #34495e;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.3s ease;
        }

        .toolbar button:hover {
            background: #3498db;
        }

        #slug {
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <h2>Admin Panel</h2>
            </div>
            <nav class="admin-nav">
                <a href="../dashboard.php"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="list.php" class="active"><i class="fas fa-newspaper"></i> Blog Bejegyzések</a>
                <a href="../../blog/index.php" target="_blank"><i class="fas fa-external-link-alt"></i> Blog Megtekintése</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Kijelentkezés</a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-plus"></i> Új Blog Bejegyzés</h1>
                <a href="list.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Vissza a listához
                </a>
            </div>

            <form action="save.php" method="POST" class="form-container" id="blogForm">
                <div class="form-grid">
                    <!-- Main Content -->
                    <div>
                        <!-- Cím -->
                        <div class="form-section">
                            <div class="form-group">
                                <label for="title">Cím *</label>
                                <input type="text" id="title" name="title" class="form-control" required maxlength="255" placeholder="Add meg a blog bejegyzés címét...">
                                <div class="char-counter" id="titleCounter">0 / 255 karakter</div>
                            </div>

                            <!-- Slug -->
                            <div class="form-group">
                                <label for="slug">URL Slug *</label>
                                <input type="text" id="slug" name="slug" class="form-control" required maxlength="255" placeholder="seo-barat-url-slug">
                                <small>SEO-barát URL (automatikusan generálódik a címből)</small>
                            </div>
                        </div>

                        <!-- Excerpt -->
                        <div class="form-section">
                            <h3>Kivonat (Excerpt)</h3>
                            <div class="form-group">
                                <textarea id="excerpt" name="excerpt" class="form-control" rows="3" maxlength="500" placeholder="Rövid összefoglaló a cikkről (listázásban jelenik meg)..."></textarea>
                                <div class="char-counter" id="excerptCounter">0 / 500 karakter (ajánlott: 150-200)</div>
                            </div>
                        </div>

                        <!-- Tartalom -->
                        <div class="form-section">
                            <h3>Tartalom *</h3>

                            <!-- Egyszerű Toolbar -->
                            <div class="toolbar">
                                <button type="button" onclick="formatText('bold')" title="Félkövér"><i class="fas fa-bold"></i></button>
                                <button type="button" onclick="formatText('italic')" title="Dőlt"><i class="fas fa-italic"></i></button>
                                <button type="button" onclick="formatText('insertUnorderedList')" title="Lista"><i class="fas fa-list"></i></button>
                                <button type="button" onclick="formatText('insertOrderedList')" title="Számozott lista"><i class="fas fa-list-ol"></i></button>
                                <button type="button" onclick="insertHeading('h2')" title="Főcím (H2)">H2</button>
                                <button type="button" onclick="insertHeading('h3')" title="Alcím (H3)">H3</button>
                                <button type="button" onclick="insertLink()" title="Link"><i class="fas fa-link"></i></button>
                            </div>

                            <div class="form-group">
                                <div id="content" contenteditable="true" class="form-control" style="border-top: none; border-radius: 0 0 6px 6px;">
                                    <p>Kezdd el írni a blog bejegyzést...</p>
                                </div>
                                <input type="hidden" name="content" id="contentInput">
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div>
                        <!-- Publikálás -->
                        <div class="sidebar-section">
                            <h3>Publikálás</h3>
                            <div class="form-group">
                                <label for="status">Státusz</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="draft">Vázlat</option>
                                    <option value="published">Publikálás most</option>
                                    <option value="scheduled">Ütemezett</option>
                                </select>
                            </div>

                            <div class="form-group" id="scheduledDateGroup" style="display: none;">
                                <label for="scheduled_for">Publikálás időpontja</label>
                                <input type="datetime-local" id="scheduled_for" name="scheduled_for" class="form-control">
                            </div>

                            <div class="btn-group">
                                <button type="submit" class="btn btn-success" style="flex: 1;">
                                    <i class="fas fa-save"></i> Mentés
                                </button>
                            </div>
                        </div>

                        <!-- Kategória -->
                        <div class="sidebar-section">
                            <h3>Kategória</h3>
                            <div class="form-group">
                                <select id="category_id" name="category_id" class="form-control">
                                    <option value="">- Válassz kategóriát -</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo e($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Kiemelt kép -->
                        <div class="sidebar-section">
                            <h3>Kiemelt Kép</h3>
                            <div class="form-group">
                                <input type="url" id="featured_image" name="featured_image" class="form-control" placeholder="https://example.com/image.jpg">
                                <small>Add meg a kép URL-jét (pl. Unsplash)</small>
                                <img id="imagePreview" class="image-preview" alt="Előnézet">
                            </div>
                        </div>

                        <!-- Címkék -->
                        <div class="sidebar-section">
                            <h3>Címkék</h3>
                            <div class="tag-selector">
                                <?php foreach ($all_tags as $tag): ?>
                                    <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>" id="tag_<?php echo $tag['id']; ?>" class="tag-checkbox">
                                    <label for="tag_<?php echo $tag['id']; ?>" class="tag-label"><?php echo e($tag['name']); ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- SEO -->
                        <div class="sidebar-section">
                            <h3>SEO Beállítások</h3>
                            <div class="form-group">
                                <label for="meta_title">Meta Title</label>
                                <input type="text" id="meta_title" name="meta_title" class="form-control" maxlength="60" placeholder="Automatikusan a címből">
                                <div class="char-counter" id="metaTitleCounter">Ajánlott: max 60 karakter</div>
                            </div>

                            <div class="form-group">
                                <label for="meta_description">Meta Description</label>
                                <textarea id="meta_description" name="meta_description" class="form-control" rows="3" maxlength="160" placeholder="Automatikusan az excerptből"></textarea>
                                <div class="char-counter" id="metaDescCounter">Ajánlott: max 160 karakter</div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>

    <script>
        // Cím -> Slug automatikus generálás
        document.getElementById('title').addEventListener('input', function() {
            const title = this.value;
            const slug = createSlug(title);
            document.getElementById('slug').value = slug;

            // Karakter számláló
            updateCounter('titleCounter', title.length, 255);

            // Meta title automatikus kitöltés
            if (!document.getElementById('meta_title').value) {
                document.getElementById('meta_title').value = title.substring(0, 60);
            }
        });

        // Slug generálás
        function createSlug(text) {
            const hungarian = ['á', 'é', 'í', 'ó', 'ö', 'ő', 'ú', 'ü', 'ű'];
            const english = ['a', 'e', 'i', 'o', 'o', 'o', 'u', 'u', 'u'];

            let slug = text.toLowerCase();
            for (let i = 0; i < hungarian.length; i++) {
                slug = slug.replace(new RegExp(hungarian[i], 'g'), english[i]);
            }
            slug = slug.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            return slug;
        }

        // Excerpt counter
        document.getElementById('excerpt').addEventListener('input', function() {
            updateCounter('excerptCounter', this.value.length, 500);

            if (!document.getElementById('meta_description').value) {
                document.getElementById('meta_description').value = this.value.substring(0, 160);
            }
        });

        // Meta counters
        document.getElementById('meta_title').addEventListener('input', function() {
            updateCounter('metaTitleCounter', this.value.length, 60);
        });

        document.getElementById('meta_description').addEventListener('input', function() {
            updateCounter('metaDescCounter', this.value.length, 160);
        });

        function updateCounter(elementId, current, max) {
            const counter = document.getElementById(elementId);
            counter.textContent = `${current} / ${max} karakter`;

            if (current > max) {
                counter.classList.add('error');
                counter.classList.remove('warning');
            } else if (current > max * 0.9) {
                counter.classList.add('warning');
                counter.classList.remove('error');
            } else {
                counter.classList.remove('warning', 'error');
            }
        }

        // Scheduled date megjelenítés
        document.getElementById('status').addEventListener('change', function() {
            const scheduledGroup = document.getElementById('scheduledDateGroup');
            scheduledGroup.style.display = this.value === 'scheduled' ? 'block' : 'none';
        });

        // Featured image preview
        document.getElementById('featured_image').addEventListener('input', function() {
            const preview = document.getElementById('imagePreview');
            if (this.value) {
                preview.src = this.value;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
        });

        // Rich text editor functions
        function formatText(command) {
            document.execCommand(command, false, null);
            document.getElementById('content').focus();
        }

        function insertHeading(tag) {
            document.execCommand('formatBlock', false, tag);
            document.getElementById('content').focus();
        }

        function insertLink() {
            const url = prompt('Add meg a link URL-jét:');
            if (url) {
                document.execCommand('createLink', false, url);
            }
            document.getElementById('content').focus();
        }

        // Form submit előtt content mentése
        document.getElementById('blogForm').addEventListener('submit', function() {
            const content = document.getElementById('content').innerHTML;
            document.getElementById('contentInput').value = content;
        });
    </script>
</body>
</html>
