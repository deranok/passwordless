<?php include_once('styles/themes.php') ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>Components | Passwordless</title>
<link rel="stylesheet" href="style.css" />
</head>

<body>
  <section>
  <h2>Colors</h2>
    <div class="-u-d-flex -u-flex-wrap">
    <?php foreach($colors as $color=>$color_vals): ?>
      <?php foreach($color_vals as $idx=>$color_val): ?>
        <div class="-u-p-1">
          <span class="-u-d-block -u-w-100-pc -u-bg-color-<?=$color?>-<?=$idx?>">&nbsp;</span>
          <span class="-u-d-block -u-w-9">-u-color-<?=$color?>-<?=$idx?></span>
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
    </div>
  </section>
  
  <section>  
  <h2>Spacings</h2>
    <ul>
      <?php foreach($spacings as $idx => $spacing): ?>
        <li class="-u-mb-1">
          <span class="-u-d-inline-block -u-w-8">-u-s-<?= $idx ?></span><span class="-u-w-<?=$idx?> -u-d-inline-block -u-bg-color-red-0">&nbsp;</span></li>
      <?php endforeach; ?>
    </ul>
  </section>
  
  <section>
  <h2>Borders</h2>
  <h3>Sizings</h3>
    <div class="-u-d-flex -u-flex-wrap -u-justify-start">
      <?php foreach($border_sizes as $idx => $size): ?>
        <span class="-u-align-center -u-d-inline-block -u-m-1 -u-w-7 -u-b-<?=$idx?> -u-bs-solid">-u-b-<?=$idx?></span>
      <?php endforeach; ?>
    </div>
  </section>
</body>

</html>
