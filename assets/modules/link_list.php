<?php function link_list()
{
    global $parent;
    ?>
    <style>
        :root {
            
            <?php
            themecolor();
            ?>
        }
    </style>
    <meta name="description"
        content="Discover high-quality Durable Medical Equipment (DME) including mobility aids, respiratory devices, and home care solutions. DM3 delivers trusted, affordable equipment backed by expert support and fast delivery. Improve patient comfort and care today.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="<?= $parent ?>assets/css/styles.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/boxicons/boxicons.min.css?key=<?= time(); ?>" rel="stylesheet">
    <link href="<?= $parent ?>assets/css/sidebar_and_navbar.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/others/others.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/bootstyle.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/media_query.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <!-- ICON -->
    <link rel="icon" type="image/x-icon" href="<?=$parent?>images/favicon.ico">


<?php } ?>
<?php function themecolor()
{
    $theme = $_SESSION['business_info']['theme'];
    if ($theme == 'red') {
        $root =  '
            --bg-primary: linear-gradient(135deg, #7f1d1d 0%, #991b1b 100%);
            --bg-secondary: #f87171;
            --bg-third: #fca5a5;
            --bg-fourth: #fecaca;
            --bg-fifth: #fee2e2;
            --avatar: linear-gradient(135deg, #7f1d1d, #dc2626);
            --dark-color: #7f1d1d;
        ';
    } elseif($theme == 'green'){
        $root = '
            --bg-primary: linear-gradient(135deg, #1b4332 0%, #2d6a4f 100%); /* Deep green gradient */
            --bg-secondary: #2d6a4f;  /* Dark green (like pine) */
            --bg-third: #52b788;      /* Medium green */
            --bg-fourth: #d8f3dc;     /* Soft mint green */
            --bg-fifth: #f0fdf4;      /* Very light mint */
            --avatar: linear-gradient(135deg, #065f46, #10b981); /* Emerald green accent */
            --dark-color: #1a3d2f;    /* Dark muted green for text or shadows */
        ';
    }elseif($theme == 'orange'){
        $root = '
            --bg-primary: linear-gradient(135deg, #7c2d12 0%, #b45309 100%); /* Dark burnt orange gradient */
            --bg-secondary: #b45309;  /* Dark orange */
            --bg-third: #f97316;      /* Medium orange */
            --bg-fourth: #fdba74;     /* Light orange / peach */
            --bg-fifth: #fff7ed;      /* Very light peach */
            --avatar: linear-gradient(135deg, #ea580c, #f97316); /* Bright orange accent */
            --dark-color: #431407;    /* Deep reddish-brown for shadows or text */
        ';
    }elseif($theme == 'black'){
        $root = '
            --bg-primary: linear-gradient(135deg, #000000 0%, #1a1a1a 100%); /* Pure black to dark gray */
            --bg-secondary: #4d4d4d;  /* Very dark gray */
            --bg-third: #bfbfbf;      /* Dark gray */
            --bg-fourth: #e0e0e0;     /* Medium gray */
            --bg-fifth: #f5f5f5;      /* Light gray */
            --avatar: linear-gradient(135deg, #333333, #666666); /* Gradient for avatar highlights */
            --dark-color: #0d0d0d;    /* Near-black for shadows or strong text */
        ';
    }else{
        $root =  '
            --bg-primary: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            --bg-secondary: #6499C1;
            --bg-third: #AFD3EA;
            --bg-fourth: #e0f2ff;
            --bg-fifth: #f0faff;
            --avatar: linear-gradient(135deg, #1e40af, #3b82f6);
            --dark-color: #1A2D42;
        ';
    }
    echo $root;
    //
}