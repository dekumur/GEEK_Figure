<?php

include("connect_db.php");

$q = $_GET['q'] ?? '';

if($q == ''){
    exit;
}

$q = mysqli_real_escape_string($conn, $q);

$query = mysqli_query($conn,"
SELECT id, name, price,
(SELECT image_url 
FROM product_images 
WHERE product_id = products.id 
ORDER BY is_main DESC, id ASC
LIMIT 1) as image
FROM products
WHERE name LIKE '%$q%'
LIMIT 5
");

while($row = mysqli_fetch_assoc($query)){

$image = $row['image'] ?: "img/no-image.png";

if ($row['image']) {
    $image = 'admin/' . ltrim($row['image'], '/');
}


echo '
<a href="product.php?id='.$row['id'].'" class="search-item">

    <img src="'.$image.'">

    <div class="search-info">
        <div class="search-title">'.$row['name'].'</div>
        <div class="search-price">'.number_format($row['price'],0,""," ").' ₽</div>
    </div>

</a>
';

}