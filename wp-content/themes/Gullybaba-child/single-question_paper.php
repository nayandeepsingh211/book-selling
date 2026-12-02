<?php
/*
* Template Name: Question Paper
* Template Post Type: question_paper
*/

get_header();


// Start the loop
while (have_posts()) : the_post();
    // Get the post object
    $post_object = get_post();

    // Get the value of the ACF field "qp_code"
    $qp_code = get_field('qp_code', $post_object->ID);

?>

    <div id="primary" class="content-area">
        <main id="main" class="site-main" role="main">
            <div class="et_pb_section et_pb_with_background et_section_regular " style="background-color: #ffedee !important;padding:60px 0;">

                <div class="et_pb_row m-auto woocommerce-page">
                    <header class="entry-header">
                        <?php the_title('<h1 class="entry-title"><b>IGNOU ' . $qp_code->name . ' Question Papers - ', '</b></h1>'); ?>
                    </header><!-- .entry-header -->

                    <?php
                    /****** product showing start here ******/

                    $args = array(
                        'post_type' => 'product',
                        'posts_per_page' => -1,
                        'tax_query' => array(
                            array(
                                'taxonomy' => $qp_code->taxonomy, // Change 'product_cat' to your desired taxonomy
                                'field'    => 'id', // You can use 'id', 'slug', or 'name'
                                'terms'    =>  $qp_code->term_id, // Your desired taxonomy term
                            ),
                        ),
                    );

                    $query = new WP_Query($args);
                    ?>
                    <div id="code-questionproducts" class="category-listing">
                        <ul class="products columns-4">
                            <?php
                            // Check if there are posts
                            if ($query->have_posts()) {
                                $titles = array();
                                while ($query->have_posts()) {
                                    $query->the_post();
									if (!has_term(array('ignou-projects', 'ignou-combos'), 'product_cat')) {
                                    	wc_get_template_part('content', 'product');
									}
                                    $titles[] = get_the_title();
                                }
                            } else {
                                echo 'No Books found';
                            }

                            /******** Product showing end here *********/
                            ?>
                        </ul>
                    </div>
                    <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

                        <div class="entry-content">
    <?php
    // Get the question paper files and sessions
    $questfiles = get_post_meta($post_object->ID, 'question_paper_files', true);
    $questsessions = get_post_meta($post_object->ID, 'ques_session_value', true);

    if (!empty($questfiles) && !empty($questsessions)) {
        function convertToDate($monthYear)
        {
            return strtotime($monthYear);
        }

        // Convert each month-year string to a comparable format
        $dates = array_map('convertToDate', $questsessions);
        array_multisort($dates, SORT_DESC, $questsessions);

        // Find the maximum and minimum values
        $maxDate = date('F Y', max($dates));
        $minDate = date('F Y', min($dates));

        echo '<h2><b>Download IGNOU ' . $qp_code->name . ' Previous Year Question Papers (' . $maxDate . ' - ' . $minDate . ')</b></h2>';

        // Check if both arrays have the same length
        if (count($questfiles) === count($questsessions)) {
    ?>
            <div class="questionspaper_lists">
                <?php
                echo '<div class="col_6"><div class="et_pb_code_inner">';
                for ($i = 0; $i < count($questfiles); $i++) {
                    echo '<div class="single_cat downloadqp"><a href="' . $questfiles[$i] . '" target="_blank"><div class="cattitle"><span>' . $questsessions[$i] . '</span></div><span class="et-pb-icon"></span></a></div>';
                }
                echo '</div></div>'; // Corrected closing div tag
                ?>
            </div>
    <?php
        } else {
            // Handle case where arrays have different lengths
            echo 'No Question paper found'; // Corrected typo in message
        }
    ?>
        <div align="center" style="margin:30px 0;">
            <?php
            $questallfiles = get_post_meta($post_object->ID, 'all_sessions', true);
            ?>
            <a class="et_pb_button_custom" href="<?=$questallfiles;?>" target="_blank">Download All Sessions in One File</a>
        </div>
    <?php
    } else {
        echo 'No question papers found.';
    }

    $term_id = get_queried_object_id();

    $course = get_the_terms($term_id, 'course-category');
    $subjects = get_the_terms($term_id, 'subject');
    $degrees = get_the_terms($term_id, 'degree');
    $languages = get_the_terms($term_id, 'languages');
    ?>

    <?php if ($languages && !is_wp_error($languages)) {
        $language_names = array();

        // Loop through each term
        foreach ($languages as $language_term) {
            // Push the term name into the array
            $language_names[] = $language_term->name;
        }
    } ?>

    <?php if ($subjects && !is_wp_error($subjects)) {
        $subject_names = array(); // Initialize an array to store the term names

        // Loop through each term
        foreach ($subjects as $subject_term) {
            // Push the term name into the array
            $subject_names[] = '<a href="' . get_term_link($subject_term->term_id) . '" target="_blank">' . $subject_term->name . '</a>';
        }
    } ?>

    <?php if ($degrees && !is_wp_error($degrees)) {
        $degree_names = array(); // Initialize an array to store the term names

        // Loop through each term
        foreach ($degrees as $degree_term) {
            // Push the term name into the array
            $degree_names[] = '<a href="' . get_term_link($degree_term->term_id) . '" target="_blank">' . $degree_term->name . '</a>';
        }
    } ?>

    <?php if ($course && !is_wp_error($course)) {
        $course_names = array(); // Initialize an array to store the term names

        // Loop through each term
        foreach ($course as $course_term) {
            // Push the term name into the array
            $course_names[] = '<a href="' . get_term_link($course_term->term_id) . '" target="_blank">' . $course_term->name . '</a>';
        }
    } ?>

    <div class="question-details">
        <h2><b>About IGNOU <?php echo $qp_code->name; ?> Question Papers</b></h2>

        <p>
            Check out the previous years IGNOU Question Papers from our most updated data-bank for <?php echo $qp_code->name; ?> (<?php echo implode(', ', $titles); ?>) Program and get an overview of how the questions are framed so you can score well in your upcoming term-end IGNOU examinations.
            <br><br>
            IGNOU <?php echo implode(', ', $subject_names); ?> previous years question papers will help you in getting used to the pattern as well as the type of questions that are asked in the IGNOU <?php echo implode(', ', $degree_names); ?> exams. It is a great way of checking your existing knowledge, preparation for the upcoming Business Organization exam, and your shortcomings in the subject.
            <br><br>
            Solving these <?php echo $qp_code->name; ?> - <?php echo implode(', ', $titles); ?> questions will boost your confidence and also make sure that you’re studying in the right direction and make new information available to you.
            <br><br>
            Find your course from the list of programs available on our website and then click on the question papers that you require such as <?php echo implode(', ', $degree_names); ?> Previous Years Question Papers and all other Previous Years Question Papers of the different courses offered by IGNOU.
            <br><br>
            The <?php echo implode(', ', $degree_names); ?> <?php echo $qp_code->name; ?> Previous Year Question Papers have been named according to the session <?php echo $maxDate; ?> - <?php echo $minDate; ?>, thereby making the Download Process easy for the students.
            <br><br>
            Practicing <?php echo $qp_code->name; ?> previous years question papers is a great way of tackling the upcoming examinations as it provides an idea of how the future question paper would be.
            <br><br>
            You can easily boost your score by getting a better understanding of the <?php echo $qp_code->name; ?> question paper framework and other <?php echo implode(', ', $degree_names); ?> Previous year question papers. With this, you can be at your best in preparation for the exams.
        </p>
    </div>
    <!-- Details table start here -->

    <div class="question-details">
        <h2><b><?php echo $qp_code->name; ?> Code Details</b></h2>

        <table class="additional_table">
            <tr>
                <td>Title</td>
                <td>:</td>
                <td><?php the_title(); ?></td>
            </tr>
            <tr>
                <td>Language(s)</td>
                <td>:</td>
                <td><?php echo implode(', ', $language_names); ?></td>
            </tr>
            <tr>
                <td>Session(s)</td>
                <td>:</td>
                <td><?php echo $maxDate; ?> - <?php echo $minDate; ?></td>
            </tr>
            <tr>
                <td>Code</td>
                <td>:</td>
                <td><?php echo $qp_code->name; ?></td>
            </tr>
            <tr>
                <td>Subject</td>
                <td>:</td>
                <td><?php echo implode(', ', $subject_names); ?></td>
            </tr>
            <tr>
                <td>Degree(s)</td>
                <td>:</td>
                <td><?php echo implode(', ', $degree_names); ?></td>
            </tr>
            <tr>
                <td>Course(s)</td>
                <td>:</td>
                <td><?php echo implode(', ', $course_names); ?></td>
            </tr>
        </table>
    </div>
    <!-- Details table end here -->
</div><!-- .entry-content -->


                    </article><!-- #post-<?php the_ID(); ?> -->
                </div>
            </div>
        </main><!-- #main -->
    </div><!-- #primary -->
<?php
// End the loop
endwhile;
// Reset post data and terminate
//wp_reset_postdata();
//die();

get_footer();
?>