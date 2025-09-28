<?php include 'header.php'?>
<div class="single-product-area">
    <div class="zigzag-bottom"></div>
    <div class="container">
        <div class="row">
            <?php
                $keyword = '';
                if (isset($_GET['keyword']) && $_GET['keyword'] !== '') {
                    $kw = addslashes($_GET['keyword']);
                    $keyword = "WHERE BookTitle LIKE '%$kw%'";
                }

                $sql = "SELECT * FROM books $keyword ORDER BY UpdatedAt DESC";
                $books = Database::GetData($sql);

                if ($books) {
                    foreach ($books as $book) {
            ?>
            <div class="col-md-3 col-sm-6">
                <div class="single-shop-product">
                    <div class="product-upper">
                        <img src="<?=$book['Thumbnail']?>" alt="<?=$book['BookTitle']?>" style="height: 320px">
                    </div>
                    <h2>
                        <a href="book-details.php?id=<?=$book['ISBN']?>">
                            <?=$book['BookTitle']?>
                        </a>
                    </h2>
                    <div class="product-carousel-price">
                        <ins><?=Helper::Currency($book['Price'])?></ins>
                    </div>

                    <div class="product-option-shop">
                        <?php if (isset($_SESSION['Role']) && $_SESSION['Role'] == 3) { ?>
                            <a class="add_to_cart_button" href="cart.php?id=<?=$book['ISBN']?>">
                                <i class="fas fa-cart-plus"></i>
                            </a>
                        <?php } ?>
                        <a class="add_to_cart_button" href="book-details.php?id=<?=$book['ISBN']?>">Chi tiết</a>
                    </div>
                </div>
            </div>
            <?php 
                    } // end foreach
                } else {
                    echo "<p class='text-center text-muted'>Không tìm thấy sản phẩm nào.</p>";
                }
            ?>
        </div>
    </div>
</div>
<?php include 'footer.php'?>
