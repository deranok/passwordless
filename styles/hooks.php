<?php include_once('themes.php'); ?>

:root {
<?php foreach($spacings as $idx => $spacing): ?>
  --u-s-<?=$idx?>: <?=$spacing?><?= is_numeric($spacing) ? 'px' : '' ?>;
<?php endforeach; ?>

<?php foreach($percentages as $idx => $percentage): ?>
  --u-pc-<?=$percentage?>: <?=$percentage?>%;
<?php endforeach; ?>

<?php foreach($displays as $idx => $display): ?>
  --u-d-<?=$idx?>: <?=$display?>;
<?php endforeach; ?>

<?php foreach($colors as $color => $color_vals): ?>
  <?php foreach($color_vals as $idx=>$color_val): ?>
  --u-color-<?=$color?>-<?=$idx?>: <?=$color_val?>;
  <?php endforeach; ?>
<?php endforeach; ?>

<?php foreach($flex as $flex_prop => $flex_prop_vals): ?>
  <?php foreach($flex_prop_vals as $val_key => $flex_prop_val): ?>
  --u-flex-<?=$flex_prop?><?= $val_key ? '-': '' ?><?=$val_key?>: <?= $flex_prop_val ?>;
  <?php endforeach; ?>
<?php endforeach;?>

<?php foreach($border_sizes as $idx => $border_size): ?>
  --u-b-<?=$idx?>: <?=$border_size?>px;
<?php endforeach; ?>

<?php foreach($border_styles as $name => $value): ?>
  --u-bs-<?=$name?>: <?=$value?>;
<?php endforeach; ?>

<?php foreach($font_sizes as $idx => $size): ?>
  --u-fsize-<?=$idx?>: <?=$size?>px;
<?php endforeach; ?>
}

/* width */
<?php foreach($spacings as $idx => $spacing): ?>
.-u-w-<?=$idx?> {width: var(--u-s-<?=$idx?>);}
<?php endforeach;?>

<?php foreach($percentages as $idx => $percentage): ?>
.-u-w-<?=$percentage?>-pc {width: var(--u-pc-<?=$percentage?>);}
<?php endforeach;?>

/*padding*/
<?php foreach($spacings as $idx => $spacing): ?>
.-u-p-<?=$idx?> {padding: var(--u-s-<?=$idx?>);}
.-u-px-<?=$idx?> {
  padding-left: var(--u-s-<?=$idx?>); 
  padding-right: var(--u-s-<?=$idx?>);
}
.-u-py-<?=$idx?> {
  padding-top: var(--u-s-<?=$idx?>); 
  padding-bottom: var(--u-s-<?=$idx?>);
}
<?php endforeach;?>

<?php foreach($directions as $d => $direction): ?>
  <?php foreach($spacings as $idx => $spacing): ?>
.-u-p<?=$d?>-<?=$idx?> {padding-<?=$direction?>: var(--u-s-<?=$idx?>);}
  <?php endforeach; ?>
<?php endforeach; ?>

<?php foreach($percentages as $idx => $percentage): ?>
.-u-p-<?=$percentage?>-pc {padding: var(--u-pc-<?=$percentage?>);}
.-u-px-<?=$percentage?>-pc {
  padding-left: var(--u-pc-<?=$percentage?>); 
  padding-right: var(--u-pc-<?=$percentage?>);
}
.-u-py-<?=$percentage?>-pc {
  padding-top: var(--u-pc-<?=$percentage?>); 
  padding-bottom: var(--u-pc-<?=$percentage?>);
}

  <?php foreach($directions as $d => $name): ?>
  .-u-p<?=$d?>-<?=$percentage?>-pc {padding-<?=$name?>: var(--u-pc-<?=$percentage?>);}
  <?php endforeach; ?>
<?php endforeach;?>

<?php foreach($directions as $d => $direction): ?>
  <?php foreach($spacings as $idx => $spacing): ?>
.-u-p<?=$d?>-<?=$idx?> {padding-<?=$direction?>: var(--u-s-<?=$idx?>);}
  <?php endforeach; ?>
<?php endforeach; ?>

/*margin*/
<?php foreach($spacings as $idx => $spacing): ?>
.-u-m-<?=$idx?> {margin: var(--u-s-<?=$idx?>);}
.-u-mx-<?=$idx?> {
  margin-left: var(--u-s-<?=$idx?>); 
  margin-right: var(--u-s-<?=$idx?>);
}
.-u-my-<?=$idx?> {
  margin-top: var(--u-s-<?=$idx?>); 
  margin-bottom: var(--u-s-<?=$idx?>);
}
<?php endforeach;?>

<?php foreach($percentages as $idx => $percentage): ?>
.-u-m-<?=$percentage?>-pc {margin: var(--u-pc-<?=$percentage?>);}
.-u-mx-<?=$percentage?>-pc {
  margin-left: var(--u-pc-<?=$percentage?>); 
  margin-right: var(--u-pc-<?=$percentage?>);
}
.-u-my-<?=$percentage?>-pc {
  margin-top: var(--u-pc-<?=$percentage?>); 
  margin-bottom: var(--u-pc-<?=$percentage?>);
}

  <?php foreach($directions as $d => $name): ?>
  .-u-m<?=$d?>-<?=$percentage?>-pc {margin-<?=$name?>: var(--u-pc-<?=$percentage?>);}
  <?php endforeach; ?>
<?php endforeach;?>

<?php foreach($directions as $d => $direction): ?>
  <?php foreach($spacings as $idx => $spacing): ?>
.-u-m<?=$d?>-<?=$idx?> {margin-<?=$direction?>: var(--u-s-<?=$idx?>);}
  <?php endforeach; ?>
<?php endforeach; ?>

/*borders*/
<?php foreach($border_sizes as $idx => $size): ?>
.-u-b-<?=$idx?> {border-width: var(--u-b-<?=$idx?>);}
.-u-bx-<?=$idx?> {
  border-left-width: var(--u-b-<?=$idx?>); 
  border-right-width: var(--u-b-<?=$idx?>);
}
.-u-by-<?=$idx?> {
  border-top-width: var(--u-b-<?=$idx?>); 
  border-bottom-width: var(--u-b-<?=$idx?>);
}
<?php endforeach;?>

<?php foreach($directions as $d => $direction): ?>
  <?php foreach($border_sizes as $idx => $size): ?>
.-u-b<?=$d?>-<?=$idx?> {border-<?=$direction?>-width: var(--u-b-<?=$idx?>);}
  <?php endforeach; ?>
<?php endforeach; ?>

/*border styles*/
<?php foreach($border_styles as $name => $value): ?>
.-u-bs-<?=$name?> {border-style: var(--u-bs-<?=$name?>);}
.-u-bxs-<?=$name?> {
  border-left-style: var(--u-bs-<?=$name?>); 
  border-right-style: var(--u-bs-<?=$name?>);
}
.-u-bys-<?=$name?> {
  border-top-style: var(--u-bs-<?=$name?>); 
  border-bottom-style: var(--u-bs-<?=$name?>);
}
<?php endforeach;?>

<?php foreach($directions as $d => $direction): ?>
  <?php foreach($border_styles as $name => $value): ?>
.-u-b<?=$d?>-<?=$name?> {border-<?=$direction?>-style: var(--u-bs-<?=$name?>);}
  <?php endforeach; ?>
<?php endforeach; ?>

/*border color*/
<?php foreach($colors as $color => $color_vals):?>
  <?php foreach($color_vals as $idx=>$color_val): ?>
.-u-b-col-<?=$color?>-<?=$idx?> {border-color: var(--u-color-<?=$color?>-<?=$idx?>);}
    <?php foreach($directions as $d => $direction): ?>
.-u-b<?=$d?>-col-<?=$color?>-<?=$idx?> {border-<?=$direction?>-color: var(--u-color-<?=$color?>-<?=$idx?>);}
    <?php endforeach; ?>
  <?php endforeach; ?>
<?php endforeach; ?>

/*border radius*/
<?php foreach($border_sizes as $idx => $border_size): ?>
.-u-brad-<?=$idx?> {border-radius: var(--u-b-<?=$idx?>);}
  <?php foreach($corner_directions as $d => $name): ?>
    .-u-brad-<?=$d?>-<?=$idx?> {border-<?=$name?>-radius: var(--u-b-<?=$idx?>);}
  <?php endforeach; ?>
<?php endforeach; ?>

<?php foreach($percentages as $idx => $percentage): ?>
.-u-brad-<?=$percentage?>-pc {border-radius: var(--u-pc-<?=$percentage?>);}
  <?php foreach($corner_directions as $d => $name): ?>
    .-u-brad-<?=$d?>-<?=$percentage?>-pc {border-<?=$name?>-radius: var(--u-pc-<?=$percentage?>);}
  <?php endforeach; ?>
<?php endforeach; ?>

/* display */
<?php foreach($displays as $idx => $display): ?>
.-u-d-<?=$idx?> {display: var(--u-d-<?=$idx?>);}
<?php endforeach;?>

/* colors */
<?php foreach($colors as $color => $color_vals): ?>
  <?php foreach($color_vals as $idx=>$color_val): ?>
.-u-color-<?=$color?>-<?=$idx?> {color: var(--u-color-<?=$color?>-<?=$idx?>); }
.hover\:color-<?=$color?>-<?=$idx+1?>:hover {color: var(--u-color-<?=$color?>-<?=$idx?>);}
.-u-bg-color-<?=$color?>-<?=$idx?> {background-color: var(--u-color-<?=$color?>-<?=$idx?>); }
  <?php endforeach; ?>
<?php endforeach; ?>

/* flexbox */
<?php foreach($flex as $flex_prop => $flex_prop_vals): ?>
  <?php foreach($flex_prop_vals as $val_key => $flex_prop_val): ?>
.-u-flex-<?=$flex_prop?><?= $val_key ? '-' : '' ?><?=$val_key?> { flex-<?=$flex_prop?>: <?= $flex_prop_val ?>; }
  <?php endforeach; ?>
<?php endforeach;?>

/*flex directions */
<?php foreach($flex_directions as $d): ?>
.-u-flex-direction-<?=$d?> { flex-direction: <?=$d?>; }
  <?php foreach($breakpoints as $name => $value): ?>
  @media(min-width: <?=$value?>px) {
    .-u-flex-direction-<?=$name?>-<?=$d?> {flex-direction: <?=$d?>;}
  }
  <?php endforeach; ?>
<?php endforeach; ?>

/* justify and align*/
<?php foreach($justify_content as $name=>$value): ?>
  .-u-justify-<?=$name?> { justify-content: <?=$value?>; }
<?php endforeach; ?>

<?php foreach($align_content as $name=>$value): ?>
.-u-align-<?=$name?> { align-content: <?=$value?>; }
<?php endforeach; ?>

/*font size*/
<?php foreach($font_sizes as $idx => $size): ?>
.-u-fsize-<?=$idx?> { font-size: var(--u-fsize-<?=$idx?>); }
<?php endforeach; ?>

/*font weight*/
<?php foreach($font_weights as $idx => $weight): ?>
.-u-fw-<?=$idx+1?> { font-weight: <?=$weight?> }
.hover\:fw-<?=$idx+1?>:hover {font-weight: <?=$weight?>;}
<?php endforeach; ?>

/*position*/
<?php foreach($positions as $pos): ?>
.-u-pos-<?=$pos?> {position: <?=$pos?>;}
<?php endforeach; ?>

/* media queries */
<?php foreach($breakpoints as $name => $bp): ?>
@media (min-width: <?=$bp?>px) {
  <?php foreach($percentages as $idx => $percentage): ?>
  .-u-w-<?=$name?>-<?=$percentage?>-pc {width: var(--u-pc-<?=$percentage?>);}
  <?php endforeach;?>
  
  <?php foreach($flex_directions as $d): ?>
  .-u-flex-direction-<?=$name?>-<?=$d?> {flex-direction: <?=$d?>;}
  <?php endforeach; ?>
  
  /* display */
  <?php foreach($displays as $idx => $display): ?>
  .-u-d-<?=$name?>-<?=$idx?> {display: var(--u-d-<?=$idx?>);}
  <?php endforeach;?>
  
  /*padding*/
  <?php foreach($spacings as $idx => $spacing): ?>
  .-u-p-<?=$name?>-<?=$idx?> {padding: var(--u-s-<?=$idx?>);}
  .-u-px-<?=$name?>-<?=$idx?> {
    padding-left: var(--u-s-<?=$idx?>); 
    padding-right: var(--u-s-<?=$idx?>);
  }
  .-u-py-<?=$name?>-<?=$idx?> {
    padding-top: var(--u-s-<?=$idx?>); 
    padding-bottom: var(--u-s-<?=$idx?>);
  }
  <?php endforeach;?>

  <?php foreach($directions as $d => $direction): ?>
    <?php foreach($spacings as $idx => $spacing): ?>
  .-u-p<?=$d?>-<?=$name?>-<?=$idx?> {padding-<?=$direction?>: var(--u-s-<?=$idx?>);}
    <?php endforeach; ?>
  <?php endforeach; ?>

  <?php foreach($percentages as $idx => $percentage): ?>
  .-u-p-<?=$name?>-<?=$percentage?>-pc {padding: var(--u-pc-<?=$percentage?>);}
  .-u-px-<?=$name?>-<?=$percentage?>-pc {
    padding-left: var(--u-pc-<?=$percentage?>); 
    padding-right: var(--u-pc-<?=$percentage?>);
  }
  .-u-py-<?=$name?>-<?=$percentage?>-pc {
    padding-top: var(--u-pc-<?=$percentage?>); 
    padding-bottom: var(--u-pc-<?=$percentage?>);
  }

    <?php foreach($directions as $d => $dname): ?>
    .-u-p<?=$d?>-<?=$name?>-<?=$percentage?>-pc {padding-<?=$dname?>: var(--u-pc-<?=$percentage?>);}
    <?php endforeach; ?>
  <?php endforeach;?>

  <?php foreach($directions as $d => $direction): ?>
    <?php foreach($spacings as $idx => $spacing): ?>
  .-u-p<?=$d?>-<?=$name?>-<?=$idx?> {padding-<?=$direction?>: var(--u-s-<?=$idx?>);}
    <?php endforeach; ?>
  <?php endforeach; ?>
  
  /* margin */
  <?php foreach($spacings as $idx => $spacing): ?>
  .-u-m-<?=$name?>-<?=$idx?> {margin: var(--u-s-<?=$idx?>);}
  .-u-mx-<?=$name?>-<?=$idx?> {
    margin-left: var(--u-s-<?=$idx?>); 
    margin-right: var(--u-s-<?=$idx?>);
  }
  .-u-my-<?=$name?>-<?=$idx?> {
    margin-top: var(--u-s-<?=$idx?>); 
    margin-bottom: var(--u-s-<?=$idx?>);
  }
  <?php endforeach;?>
  
  <?php foreach($percentages as $idx => $percentage): ?>
  .-u-m-<?=$name?>-<?=$percentage?>-pc {margin: var(--u-pc-<?=$percentage?>);}
  .-u-mx-<?=$name?>-<?=$percentage?>-pc {
    margin-left: var(--u-pc-<?=$percentage?>); 
    margin-right: var(--u-pc-<?=$percentage?>);
  }
  .-u-my-<?=$name?>-<?=$percentage?>-pc {
    margin-top: var(--u-pc-<?=$percentage?>); 
    margin-bottom: var(--u-pc-<?=$percentage?>);
  }

  <?php foreach($directions as $d => $dir_name): ?>
  .-u-m<?=$d?>-<?=$name?>-<?=$percentage?>-pc {margin-<?=$dir_name?>: var(--u-pc-<?=$percentage?>);}
  <?php endforeach; ?>
  <?php endforeach;?>
  
  <?php foreach($directions as $d => $direction): ?>
  <?php foreach($spacings as $idx => $spacing): ?>
  .-u-m<?=$d?>-<?=$name?>-<?=$idx?> {margin-<?=$direction?>: var(--u-s-<?=$idx?>);}
  <?php endforeach; ?>
  <?php endforeach; ?>
  
  /*font size*/
  <?php foreach($font_sizes as $idx => $size): ?>
  .-u-fsize-<?=$name?>-<?=$idx?> { font-size: var(--u-fsize-<?=$idx?>); }
  <?php endforeach; ?>
  
  /*position*/
  <?php foreach($positions as $pos): ?>
  .-u-pos-<?=$name?>-<?=$pos?> {position: <?=$pos?>;}
  <?php endforeach; ?>
}
<?php endforeach; ?>
