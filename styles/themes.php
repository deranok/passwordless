<?php
  $spacings = ['auto' => 'auto', 0, 4, 8, 12, 16, 24, 32, 48, 64, 96, 128, 192, 256, 384, 512, 640, 768];
  $percentages = [
     0,  5, 10, 15, 20, 25, 30, 35, 40, 45, 50,
    55, 60, 65, 70, 75, 80, 85, 90, 95, 100,
  ];
  $displays = [
    'inline-block' => 'inline-block',
    'flex' => 'flex',
    'inline' => 'inline',
    'block' => 'block',
    'inline-flex' => 'inline-flex',
    'none' => 'none',
  ];
  $flex = [
    'wrap' => ['' => 'wrap', 'nowrap' => 'nowrap', 'reverse' => 'wrap-reverse'],
  ];
  $flex_directions = [
    'row', 'row-reverse', 'column', 'column-reverse',
  ];
  $directions = ['t' => 'top', 'b' => 'bottom', 'l' => 'left', 'r' => 'right'];
  $corner_directions = ['tr' => 'top-left', 'tl' => 'top-right', 'bl' => 'bottom-left', 'br' => 'bottom-right'];
  $colors = [
    'color_1' => [
      '#ffabab', '#ff8e8e', '#ff7070', '#ff5353', '#ff3636', '#ff1818', 
      '#fa0000', '#dc0000', '#bf0000', '#a20000', '#840000', '#670000',
    ],
    'color_2' => [
      '#CCF4F8', '#A6ECF2', '#80E5ED', '#59DDE8', '#33D5E2', '#0DCDDD',
      '#00ACBA', '#008D99', '#006F78', '#005158', '#003337', '#001416',
    ],
    'color_3' => [
      '#F2F8FC', '#E9F3FA', '#DFEEF8', '#D5E8F6', '#CCE3F4', '#C2DEF2',
      '#A2BBCD', '#869AA9', '#697985', '#4C5860', '#30373C', '#131618',
    ],
    'color_4' => [
      '#F2F8FC', '#E6ECF1', '#D9E1E6', '#CDD5DC', '#C0CAD1', '#B4BEC6',
      '#A7B3BB', '#9BA7B0', '#8E9CA5', '#82909B', '#758590', '#697985',
    ],
  ];
  $border_sizes = [0, 1, 2, 4, 6, 8];
  $border_styles = [
    'none' => 'none', 
    'dotted' => 'dotted',
    'dashed' => 'dashed',
    'solid' => 'solid',
  ];
  
  $justify_content = [
    'between' => 'space-between',
    'around' => 'space-around',
    'evenly' => 'space-evenly',
    'stretch' => 'stretch',
    'start' => 'start'
  ];
  
  $align_content = [
    'center' => 'center',
    'end' => 'end',
    'start' => 'start', 
  ];
  
  $font_sizes = [10, 12, 14, 16, 18, 20, 24, 30, 36, 48, 60, 72];
  $font_weights = [100, 200, 300, 400, 500, 600, 700, 800, 900];
  
  $breakpoints = [  
    'xs' => 0,
    'sm' => 576,
    'md' => 768,
    'lg' => 992,
    'xl' => 1200,
    'xxl' => 1400,
  ];
  
  $positions = ["static","relative","absolute","fixed","sticky",];
?>
