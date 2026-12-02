<?php
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');
global $product;
global $wpdb;
if (isset($_POST['productId'])) {
    $productId = intval($_POST['productId']);
    
	if (has_term('ignou-customized-projects-prepared-for-you', 'product_cat', $productId)) {
        $product_permalink = site_url().'/ignou-customized-projects/?id=' . $productId;
    }
	else {
		$product_permalink = get_permalink($productId);
	}
    echo json_encode(array('permalink' => $product_permalink));
}
else {
	$keyword = preg_replace('/[^a-zA-Z0-9]/', '', $_POST['keyword']);
	
	$query1 = "
		SELECT ID FROM {$wpdb->posts}
		WHERE post_type = 'product'
		AND post_status = 'publish'
		AND REPLACE(REPLACE(post_title, '-', ''), ' ', '') LIKE '%$keyword%';
	";
	
    $query2 = "
        SELECT p.ID FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
        INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
        INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
        WHERE p.post_type = 'product'
		AND p.post_status = 'publish'
        AND (
			tt.taxonomy = 'code' OR 
			tt.taxonomy = 'subject' OR 
			tt.taxonomy = 'product_cat'
		)
        AND REPLACE(REPLACE(t.name, '-', ''), ' ', '') LIKE '%$keyword%'
			ORDER BY 
			CASE 
				WHEN tt.taxonomy = 'code' THEN t.name
				ELSE NULL
			END ASC,
			t.name ASC
		LIMIT 50;
    ";

    // Get product IDs from both queries
    $product_ids1 = $wpdb->get_col($query1);
    $product_ids2 = $wpdb->get_col($query2);

    // Combine and remove duplicates
    $product_ids = array_unique(array_merge($product_ids2, $product_ids1));

    // Display the products
    if (!empty($product_ids)) {
        foreach ($product_ids as $product_id) {
            $product = wc_get_product($product_id);
            if ($product) {
                // Get the custom taxonomy terms for this product
                $terms = get_the_terms($product_id, 'code');
                $term_names = array();
                if ($terms && !is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $term_names[] = $term->name;
                    }
                }
				$subjects = get_the_terms($product_id, 'subject');
                $subject_names = array();
                if ($subjects && !is_wp_error($subjects)) {
                    foreach ($subjects as $subject) {
                        $subject_names[] = $subject->name;
                    }
                }

                // Get the product categories
                $categories = get_the_terms($product_id, 'product_cat');
                $parent_category_name = '';
				$subcategories = array();
				$exclude_product = false;
                if ($categories && !is_wp_error($categories)) {
                    foreach ($categories as $category) {
                        if ($category->parent == 0) { 
							if ($category->slug == 'ignou-combos') { // Exclude 'ignou-combos' parent category
                                $exclude_product = true;
                                break;
                            }
                            $parent_category_name = $category->name;
//                             break;
                        	// Get subcategories
							$subcategories_args = array(
								'taxonomy' => 'product_cat',
								'child_of' => $category->term_id,
								'hide_empty' => false
							);
							$subcategories = get_terms($subcategories_args);
						}
                    }
                }
				if ($exclude_product) {
                    continue;
                }
                //echo '<a href="' . get_permalink($product_id) . '">' . $product->get_name() . '</a>';
                if ($parent_category_name) {
                    $pname = $parent_category_name. ' > ';
                }
				
                if (!empty($term_names)) {
                    $codename = implode(', ', $term_names) . ' > ';
                }
				if (!empty($subject_names)) {
                    $subjectname = implode(', ', $subject_names);
                }
                if (!empty($subcategories)) {
					$subcategory_names = array();
					foreach ($subcategories as $subcategory) {
						if (stripos($subcategory->name, $keyword) !== false) {
							$subcategory_names[] = $subcategory->name;
						}
					}

					if (!empty($subcategory_names)) {
						$sname = implode(', ', $subcategory_names) . ' > ';
						$product_text = $codename . $pname . $sname . $subjectname . ' - '. $product->get_name();
					} else {
						$product_text = $codename . $pname . $subjectname . ' - '. $product->get_name();
					}
				} else {
					$product_text = $codename . $pname . $subjectname . ' - '. $product->get_name();
				}
				$results[] = array(
					'id' => $product_id,
					'text' => $product_text
				);
				
            }
        }
   
    }
	else {
		$product_text = 'No result found!';
		$results[] = array(
			'id' => 0,
			'text' => $product_text
		);
	}

	echo json_encode($results);
	exit;

}
?>