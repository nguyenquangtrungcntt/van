<?php include '../header.php'?>

<?php
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // ============= Upload ảnh (tùy chọn) =============
        $image_path = ''; // sẽ lưu vào DB dạng: /assets/img/books/xxx.png
        if (isset($_FILES['pic']) && $_FILES['pic']['error'] === UPLOAD_ERR_OK) {
            // Thư mục thật trên máy (Windows): C:\xampp\htdocs\assets\img\books\
            $uploadDir = __DIR__ . '/../../assets/img/books/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            // Tạo tên file an toàn + tránh đè
            $origName = basename($_FILES['pic']['name']);
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $base     = pathinfo($origName, PATHINFO_FILENAME);
            $safeBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', $base);
            $newName  = $safeBase . '_' . date('Ymd_His') . ($ext ? ('.' . $ext) : '');
            $target   = $uploadDir . $newName;

            if (move_uploaded_file($_FILES['pic']['tmp_name'], $target)) {
                // Đường dẫn tương đối để hiển thị trên web (bắt đầu bằng / như bạn yêu cầu)
                $image_path = '/assets/img/books/' . $newName;
            }
        

        }

        // ============= ADD item =============
        if (isset($_POST['action']) && $_POST['action'] == 'add') {
            $isbn         = addslashes($_POST['isbn'] ?? '');
            $name         = addslashes($_POST['name'] ?? '');
            $description  = addslashes($_POST['description'] ?? '');
            $publish_year = (int)($_POST['publish_year'] ?? 0);
            $weight       = (float)($_POST['weight'] ?? 0);
            $size_w       = (int)($_POST['size_width'] ?? 0);
            $size_h       = (int)($_POST['size_height'] ?? 0);
            $page         = (int)($_POST['page'] ?? 0);
            $language     = addslashes($_POST['language'] ?? '');
            $price        = (float)($_POST['price'] ?? 0);
            $category     = (int)($_POST['category'] ?? 0);
            $publish      = (int)($_POST['publish'] ?? 0);

            $sizeStr = $size_w . ' x ' . $size_h;

            if (!empty($name) && !empty($isbn)) {
                // Chỉ định cột rõ ràng để tránh lệ thuộc thứ tự cột trong DB
                $sql = "
                INSERT INTO books 
                (ISBN, BookTitle, Description, PublishYear, Weight, Size, PageNumber, Thumbnail, LanguageID, Price, QuantitySold, InventoryNumber, CategoryID, PublishID, UpdatedAt)
                VALUES
                ('$isbn', '$name', '$description', $publish_year, $weight, '$sizeStr', $page, " . 
                ($image_path ? "'$image_path'" : "NULL") . ", '$language', $price, 0, 0, $category, $publish, NOW(3))
            ";


                if (Database::NonQuery($sql)) {
                    $message = ['type' => 'success', 'text' => 'Thêm thành công'];
                } else {
                    $message = ['type' => 'danger', 'text' => 'Không thể thêm sách.'];
                }
            } else {
                $message = ['type' => 'warning', 'text' => 'ISBN và Tên sách không được trống'];
            }
        }

        // ============= EDIT item =============
        if (isset($_POST['action']) && $_POST['action'] == 'edit') {
            $id           = addslashes($_GET['edit-id'] ?? '');
            $name         = addslashes($_POST['name'] ?? '');
            $description  = addslashes($_POST['description'] ?? '');
            $publish_year = (int)($_POST['publish_year'] ?? 0);
            $weight       = (float)($_POST['weight'] ?? 0);
            $size_w       = (int)($_POST['size_width'] ?? 0);
            $size_h       = (int)($_POST['size_height'] ?? 0);
            $page         = (int)($_POST['page'] ?? 0);
            $language     = addslashes($_POST['language'] ?? '');
            $price        = (float)($_POST['price'] ?? 0);
            $category     = (int)($_POST['category'] ?? 0);
            $publish      = (int)($_POST['publish'] ?? 0);

            $sizeStr = $size_w . ' x ' . $size_h;

            if (!empty($name) && !empty($id)) {
                // Nếu có ảnh mới -> cập nhật Thumbnail, không thì giữ nguyên
                $thumbnail_sql = $image_path ? "Thumbnail = '$image_path', " : '';

                $sql = "
                UPDATE books SET
                    $thumbnail_sql
                    BookTitle   = '$name',
                    Description = '$description',
                    PublishYear = $publish_year,
                    Weight      = $weight,
                    Size        = '$sizeStr',
                    PageNumber  = $page,
                    LanguageID  = '$language',
                    Price       = $price,
                    CategoryID  = $category,
                    PublishID   = $publish,
                    UpdatedAt   = NOW(3)
                WHERE ISBN = '$id'
            ";


                if (Database::NonQuery($sql)) {
                    $message = ['type' => 'success', 'text' => 'Cập nhật thành công'];
                } else {
                    $message = ['type' => 'danger', 'text' => 'Không thể cập nhật sách.'];
                }
            } else {
                $message = ['type' => 'warning', 'text' => 'Tên sách không được trống'];
            }
        }
    }

    // ============= DELETE item =============
    if (isset($_GET['del-id'])) {
        $id = addslashes($_GET['del-id'] ?? '');
        if ($id !== '') {
            $sql = "DELETE FROM books WHERE ISBN = '$id'";
            if (Database::NonQuery($sql)) {
                $message = ['type' => 'success', 'text' => 'Xoá thành công'];
            } else {
                $message = ['type' => 'danger', 'text' => 'Không thể xoá sách.'];
            }
        }
    }
?>

<?php include '../sidebar.php'?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Sách</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item">
                            <a href="<?=ADMIN_URL?>/"><i class="fas fa-home"></i></a>
                        </li>
                        <li class="breadcrumb-item active">Sách</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <?php include '../alert.php'?>

        <!-- Modal: Add -->
        <div class="modal fade" id="modal-add" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable" role="document" style="max-width: 800px">
                <form class="modal-content" method="POST" enctype="multipart/form-data">
                    <div class="modal-header bg-primary">
                        <h5 class="modal-title">Thêm sách</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>ISBN</label>
                                <input type="text" name="isbn" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Tên sách</label>
                                <input type="text" name="name" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Mô tả</label>
                                <input type="text" name="description" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Năm xuất bản</label>
                                <select class="form-control" name="publish_year">
                                    <?php for ($i = 2016; $i <= 2025; $i++) { echo "<option value='$i'>$i</option>"; } ?>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Trọng lượng</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="weight" class="form-control">
                                    <div class="input-group-append">
                                        <span class="input-group-text">gam</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Kích thước</label>
                                <div class="input-group">
                                    <input type="number" name="size_width" class="form-control" placeholder="width">
                                    <div class="input-group-append">
                                        <span class="input-group-text">x</span>
                                    </div>
                                    <input type="number" name="size_height" class="form-control" placeholder="height">
                                    <div class="input-group-append">
                                        <span class="input-group-text">mm</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Số trang</label>
                                <input type="number" name="page" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Hình ảnh</label>
                                <input type="file" name="pic" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Ngôn ngữ</label>
                                <select class="form-control" name="language">
                                    <?php
                                        $sql = 'SELECT * FROM languages';
                                        $languages = Database::GetData($sql);
                                        if ($languages) {
                                            foreach ($languages as $lang) {
                                                echo '<option value="' . htmlspecialchars($lang['LanguageID']) . '">' . htmlspecialchars($lang['LanguageName']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Giá</label>
                                <input type="number" step="0.01" name="price" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Thể loại</label>
                                <select class="form-control" name="category">
                                    <?php
                                        $sql = 'SELECT * FROM categories';
                                        $categories = Database::GetData($sql);
                                        if ($categories) {
                                            foreach ($categories as $cate) {
                                                echo '<option value="' . (int)$cate['CategoryID'] . '">' . htmlspecialchars($cate['CategoryName']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Nhà xuất bản</label>
                                <select class="form-control" name="publish">
                                    <?php
                                        $sql = 'SELECT * FROM publishes';
                                        $publishes = Database::GetData($sql);
                                        if ($publishes) {
                                            foreach ($publishes as $pub) {
                                                echo '<option value="' . (int)$pub['PublishID'] . '">' . htmlspecialchars($pub['PublishName']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Huỷ</button>
                        <button name="action" value="add" class="btn btn-success">Thêm</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Edit -->
        <?php
            $id = addslashes($_GET['edit-id'] ?? '');
            $book = [];
            if ($id !== '') {
                $sql = "SELECT * FROM books WHERE ISBN = '$id'";
                $book = Database::GetData($sql, ['row' => 0]);
            }
        ?>
        <div class="modal fade" id="modal-edit" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable" role="document" style="max-width: 800px">
                <form class="modal-content" method="POST" enctype="multipart/form-data">
                    <div class="modal-header bg-primary">
                        <h5 class="modal-title">Sửa sách</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <?php if ($book) { ?>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>ISBN</label>
                                <input type="text" value="<?=htmlspecialchars($book['ISBN'])?>" class="form-control" disabled>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Tên sách</label>
                                <input type="text" name="name" value="<?=htmlspecialchars($book['BookTitle'])?>" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Mô tả</label>
                                <input type="text" name="description" value="<?=htmlspecialchars($book['Description'])?>" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Năm xuất bản</label>
                                <select class="form-control" name="publish_year">
                                    <?php
                                        for ($i = 2016; $i <= 2025; $i++) {
                                            $selected = ($i == (int)$book['PublishYear']) ? 'selected' : '';
                                            echo "<option value='$i' $selected>$i</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Trọng lượng</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="weight" value="<?=htmlspecialchars($book['Weight'])?>" class="form-control">
                                    <div class="input-group-append"><span class="input-group-text">gam</span></div>
                                </div>
                            </div>
                            <div class="col-md-6 form-group">
                                <?php $size = explode(' x ', $book['Size'] ?? '0 x 0'); ?>
                                <label>Kích thước</label>
                                <div class="input-group">
                                    <input type="number" value="<?= (int)($size[0] ?? 0) ?>" name="size_width" class="form-control">
                                    <div class="input-group-append"><span class="input-group-text">x</span></div>
                                    <input type="number" value="<?= (int)($size[1] ?? 0) ?>" name="size_height" class="form-control">
                                    <div class="input-group-append"><span class="input-group-text">mm</span></div>
                                </div>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Số trang</label>
                                <input type="number" name="page" value="<?= (int)$book['PageNumber'] ?>" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Hình ảnh (chọn nếu muốn thay)</label>
                                <input type="file" name="pic" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Ngôn ngữ</label>
                                <select class="form-control" name="language">
                                    <?php
                                        $sql = 'SELECT * FROM languages';
                                        $languages = Database::GetData($sql);
                                        if ($languages) {
                                            foreach ($languages as $lang) {
                                                $selected = ($lang['LanguageID'] == $book['LanguageID']) ? 'selected' : '';
                                                echo '<option value="' . htmlspecialchars($lang['LanguageID']) . '" ' . $selected . '>' . htmlspecialchars($lang['LanguageName']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Giá</label>
                                <input type="number" step="0.01" name="price" value="<?= (float)$book['Price'] ?>" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Thể loại</label>
                                <select class="form-control" name="category">
                                    <?php
                                        $sql = 'SELECT * FROM categories';
                                        $categories = Database::GetData($sql);
                                        if ($categories) {
                                            foreach ($categories as $cate) {
                                                $selected = ($cate['CategoryID'] == $book['CategoryID']) ? 'selected' : '';
                                                echo '<option value="' . (int)$cate['CategoryID'] . '" ' . $selected . '>' . htmlspecialchars($cate['CategoryName']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Nhà xuất bản</label>
                                <select class="form-control" name="publish">
                                    <?php
                                        $sql = 'SELECT * FROM publishes';
                                        $publishes = Database::GetData($sql);
                                        if ($publishes) {
                                            foreach ($publishes as $pub) {
                                                $selected = ($pub['PublishID'] == $book['PublishID']) ? 'selected' : '';
                                                echo '<option value="' . (int)$pub['PublishID'] . '" ' . $selected . '>' . htmlspecialchars($pub['PublishName']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <?php } else { ?>
                            <p class="text-muted">Không tìm thấy sách để sửa.</p>
                        <?php } ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Huỷ</button>
                        <button name="action" value="edit" class="btn btn-success">Sửa</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="container-fluid">
            <div class="row my-2 d-flex-end">
                <button type="button" class="btn btn-success mx-2" data-toggle="modal" data-target="#modal-add">
                    <i class="fas fa-plus"></i>
                </button>
                <form method="GET">
                    <div class="input-group">
                        <input type="text" name="keyword" placeholder="Từ khoá" class="form-control" value="<?=htmlspecialchars($_GET['keyword'] ?? '')?>">
                        <div class="input-group-append">
                            <button class="btn btn-outline-info"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="row my-2">
                <div class="card" style="width: 100%">
                    <div class="card-body">
                        <table class="table table-hover table-bordered">
                            <thead class="table-warning">
                                <tr>
                                    <th>ISBN</th>
                                    <th>Tên sách</th>
                                    <th>Hình ảnh</th>
                                    <th>Ngôn ngữ</th>
                                    <th>Giá</th>
                                    <th>Thể loại</th>
                                    <th width="160">Công cụ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                    $page  = (int)($_GET['page'] ?? 1);
                                    $pager = (new Pagination())->get('books', $page, ROW_OF_PAGE);

                                    $kwRaw = $_GET['keyword'] ?? '';
                                    $kw    = addslashes($kwRaw);
                                    $keywordSql = $kw ? "AND BookTitle LIKE '%$kw%'" : '';

                                    $sql = "SELECT * FROM books, languages, categories 
                                            WHERE books.LanguageID = languages.LanguageID 
                                              AND books.CategoryID = categories.CategoryID 
                                              $keywordSql 
                                            ORDER BY UpdatedAt DESC 
                                            LIMIT " . (int)$pager['StartIndex'] . ', ' . (int)ROW_OF_PAGE;

                                    $books = Database::GetData($sql);

                                    if ($books) {
                                        foreach ($books as $book) {
                                            echo '
                                                <tr>
                                                    <th>' . htmlspecialchars($book['ISBN']) . '</th>
                                                    <td>' . htmlspecialchars($book['BookTitle']) . '</td>
                                                    <td class="text-center"><img height="60" src="' . htmlspecialchars($book['Thumbnail']) . '" alt="" /></td>
                                                    <td>' . htmlspecialchars($book['LanguageName']) . '</td>
                                                    <td>' . Helper::Currency($book['Price']) . '</td>
                                                    <td>' . htmlspecialchars($book['CategoryName']) . '</td>
                                                    <td>
                                                        <a href="' . 'book-details.php?id=' . rawurlencode($book['ISBN']) . '" class="btn btn-info"><i class="fas fa-eye"></i></a>
                                                        <a href="?edit-id=' . htmlspecialchars($book['ISBN']) . '" class="btn btn-warning"><i class="fas fa-marker"></i></a>
                                                        <a onclick="removeRow(\'' . addslashes($book['ISBN']) . '\')" class="btn btn-danger"><i class="fas fa-trash-alt"></i></a>
                                                    </td>
                                                </tr>
                                            ';
                                        }
                                    } else {
                                        echo '<tr><td colspan="100%" class="text-center">Không có dữ liệu</td></tr>';
                                    }
                                ?>
                                <button type="button" data-toggle="modal" data-target="#modal-edit" hidden>
                                    <i class="fas fa-plus"></i>
                                </button>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="row my-2 d-flex-between">
                <div>Hiển thị từ <?=$pager['StartPage']?> đến <?=$pager['EndPage']?> của <?=$pager['TotalItems']?> bản ghi</div>
                <ul class="pagination">
                    <?php
                        for ($i = 1; $i <= $pager['TotalPages']; $i++) {
                            $active = ($page == $i) ? 'active' : '';
                            echo '<li class="page-item ' . $active . '">
                                <a class="page-link" href="?page=' . $i . '">' . $i . '</a>
                            </li>';
                        }
                    ?>
                </ul>
            </div>
        </div>
    </section>
    <!-- /.content -->
</div>
<?php include '../footer.php'?>

<script>
$(document).ready(function() {
    function GetParameterValues(param) {
        var url = window.location.href.split('?')[1];
        if (!url) return undefined;
        var pairs = url.split('&');
        for (var i = 0; i < pairs.length; i++) {
            var p = pairs[i].split('=');
            if (p[0] == param) return decodeURIComponent(p[1] || '');
        }
        return undefined;
    }

    if (GetParameterValues('edit-id') !== undefined) {
        document.querySelector("[data-target='#modal-edit']").click();
    }
});

function removeRow(id) {
    if (confirm('Bạn có chắc chắn muốn xoá không?')) {
        window.location = '?del-id=' + encodeURIComponent(id);
    }
}
</script>
