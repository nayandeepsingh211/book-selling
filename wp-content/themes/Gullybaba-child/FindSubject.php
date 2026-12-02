<?php
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');
global $product;
global $wpdb;
$type=$_POST["type"];
if($type=='15') {
	$parent_ids = array(15, 30);
}
elseif($type=='1090') {
	$parent_ids = array(1090, 1089);
}
elseif($type=='496') {
	$parent_ids = array(496, 42);
}
else {
	$parent_ids = array(527);
}
$degree=$_POST["degree"];
$subject = '';
if(isset($_POST["subject"])) {
    $subject = $_POST["subject"];
}
$child_categories = array();

if($degree=='0') {
	foreach ($parent_ids as $parent_id) {
		$child_args = array(
			'taxonomy'     => 'product_cat',
			'parent'       => $parent_id,
			'hide_empty'   => false,
			'orderby'      => 'name',
			'order'        => 'ASC',
			'number' => 500
		);
		$categories = get_categories( $child_args );
		//echo '<option value="0" selected disbaled>Select Degree</option>';
		if (!empty($categories)) {
			$child_categories = array_merge($child_categories, $categories);
		}
	}
	echo '<option value="0" selected disabled>Select Degree</option>';
	if (!empty($child_categories)) {
		foreach ($child_categories as $child_category) {
			echo '<option value="' . $child_category->term_id . '">' . $child_category->name . '</option>';
		}
	}
}
elseif($type !='' && $degree !='' && $subject !='') {
	$args = array(
    'post_type' => 'product',
    'posts_per_page' => -1,
    'tax_query' => array(
        'relation' => 'AND',
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $type, // Product Category ID
            'operator' => 'IN',
        ),
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $degree, // Sub-Category ID
            'operator' => 'IN',
        ),
    ),
    'orderby' => 'title',
    'order' => 'ASC',
);

$products_query = new WP_Query( $args );
$displayed_subjects = array();

// Collect all subjects
if ( $products_query->have_posts() ) {
	echo '<option value="0" selected disabled>Select Subject</option>';
    while ( $products_query->have_posts() ) {
        $products_query->the_post();
        $subject_terms = get_the_terms( get_the_ID(), 'subject' );
        if ( $subject_terms && ! is_wp_error( $subject_terms ) ) {
            foreach ( $subject_terms as $term ) {
                // Check if term exists in $displayed_subjects array before adding
                $exists = false;
                foreach ($displayed_subjects as $displayed_subject) {
                    if ($displayed_subject['name'] === $term->name) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $displayed_subjects[] = array(
                        'id' => $term->term_id,
                        'name' => $term->name
                    );
                }
            }
        }
    }
    wp_reset_postdata(); // Reset post data

    // Sort subjects alphabetically by name
    usort($displayed_subjects, function($a, $b) {
        return strcmp($a['name'], $b['name']);
    });

    // Display subjects
    //echo '<option value="0" selected disabled>Select Subject</option>';
    foreach ($displayed_subjects as $subject) {
        echo '<option value="' . $subject['id'] . '">' . $subject['name'] . '</option>';
    }
} else {
    echo '<option value="0">No subject found!</option>';
}


}
// elseif($type !='' && $degree !='' && $subject !='') {
elseif($type !='' && $degree !='' && $subject=='') {
	$args = array(
    'post_type' => 'product',
	'posts_per_page' => -1,
    'tax_query' => array(
        'relation' => 'AND',
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $parent_ids, // Product Category ID
            'operator' => 'IN',
        ),
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $degree, // Sub-Category ID
            'operator' => 'IN',
        ),
// 		array(
//             'taxonomy' => 'subject',
//             'field'    => 'term_id',
//             'terms'    => $subject, // Subject ID
//             'operator' => 'IN',
//         ),
    ),
	'orderby' => 'title',
	'order' => 'ASC'
);

$products_query = new WP_Query( $args );
$displayed_codes = array();
echo '<option value="0" selected disabled>Select Code</option>';
if ( $products_query->have_posts() ) {
	while ( $products_query->have_posts() ) {
		$products_query->the_post();
		$code_terms = get_the_terms( get_the_ID(), 'code' );
		if ( $code_terms && ! is_wp_error( $code_terms ) ) {
			foreach ( $code_terms as $code_term ) {
				// Check if code exists in $displayed_codes array before adding
				$exists = false;
				foreach ($displayed_codes as $displayed_code) {
					if ($displayed_code['name'] === $code_term->name) {
						$exists = true;
						break;
					}
				}
				if (!$exists) {
					$product_permalink = get_permalink();
					$displayed_codes[] = array(
                        'id' => $code_term->term_id,
                        'name' => $code_term->name,
						'permalink' => $product_permalink
                    );
				}
			}
		}
	}
	wp_reset_postdata(); // Reset post data

	// Sort codes alphabetically by name
	usort($displayed_codes, function($a, $b) {
		return strcmp($a['name'], $b['name']);
	});

	// Display codes
	foreach ($displayed_codes as $code) {
		echo '<option value="' . $code['permalink'] . '">' . $code['name'] . '</option>';
	}
} else {
	echo '<option value="0">No codes found!</option>';
}

}