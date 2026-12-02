jQuery(document).ready(function($) {
	$('.select_multiple').select2({
		multiple: true
	});
    function addCategorySearch() {
        var $select = $('#taxonomy-product_cat');
        var $input = $('<input type="text" id="category-search" placeholder="Search categories..." style="width:100%;border-color:#ddd;margin:10px 0;">');
        $select.before($input);
        $("#category-search").on("keyup", function() {
			var value = $(this).val().toLowerCase();
			$("#product_catchecklist li").filter(function() {
			  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
			});
		});
    }
    addCategorySearch();
	
	function addCourseCategorySearch() {
        var $select = $('#course-category-all');
        var $input = $('<input type="text" id="course-category-search" placeholder="Search categories..." style="width:100%;border-color:#ddd;margin:10px 0;">');
        $select.before($input);
        $("#course-category-search").on("keyup", function() {
			var value = $(this).val().toLowerCase();
			$("#course-categorychecklist li").filter(function() {
			  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
			});
		});
    }
    addCourseCategorySearch();
	
	function addDegreeSearch() {
        var $select = $('#degree-all');
        var $input = $('<input type="text" id="degree-search" placeholder="Search degree..." style="width:100%;border-color:#ddd;margin:10px 0;">');
        $select.before($input);
        $("#degree-search").on("keyup", function() {
			var value = $(this).val().toLowerCase();
			$("#degreechecklist li").filter(function() {
			  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
			});
		});
    }
    addDegreeSearch();
	
	function addSubjectSearch() {
        var $select = $('#subject-all');
        var $input = $('<input type="text" id="subject-search" placeholder="Search subject..." style="width:100%;border-color:#ddd;margin:10px 0;">');
        $select.before($input);
        $("#subject-search").on("keyup", function() {
			var value = $(this).val().toLowerCase();
			$("#subjectchecklist li").filter(function() {
			  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
			});
		});
    }
    addSubjectSearch();
	
    $('.custom-taxonomy-filter').change(function() {
      var checkedRadioValues = [];

     $('.custom-taxonomy-filter option:selected').each(function() {
        var name = $(this).attr('name');
        var value = $(this).data('term');
        checkedRadioValues.push({name: name, value: value});
    });

	var dval = $('.custom-subject-filter').data('val');
    checkedRadioValues.push({name: 'product_cat', value: dval});
	     $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'custom_taxonomy_filter',
                terms: checkedRadioValues,
            },
            success: function(response) {
                $('#left-area ul.products').html(response);
				$('.woocommerce nav.woocommerce-pagination').hide();
            },
        });
    });
	$('#ques_sessions').change(function() {
            var selectedTermName = $('#ques_sessions option:selected').text();
		      $('.file-inputs').append('<div class="question-per"><div class="question-group"><label>Session Name *</label><input type="text" name="ques_session_value[]" value="' + selectedTermName + '" readonly required></div><div class="question-group"><label>File URL *</label><input type="text" name="question_paper_files[]" value="" required></div><button class="remove-file">Remove</button></div>');
        });

        $('.file-inputs').on('click', '.remove-file', function(e) {
            e.preventDefault();
            $(this).parent('div').remove();
        });
	
$(".next-step").click(function(){
        var isValid = true;
        $(".wpcf7-validates-as-required").each(function(){
            if ($.trim($(this).val()) === "") {
                isValid = false;
                $(this).css({"border": "1px solid red"});
            } else {
                $(this).css({"border": ""});
            }
        });

        if (isValid) {
			var codassign = $('input[name="your-code"]').val();
			var degassign = $('input[name="your-degree"]').val();
			var sessgassign = $('select[name="ChooseSession"]').val();
			var delivgassign = $('select[name="DeliveryMethod"]').val();
			$('.assigncode').text(codassign);
			$('.assigndegree').text(degassign);
			$('.assignsession').text(sessgassign);
			$('.assigntype').text(delivgassign);
            $(".verifieddetails").removeClass("hide");
			$('.reqdalert').html('');
        } else {
           $('.reqdalert').html('<span style="color: red;">Please fill the required fields<br></span>');
        }
    });

document.querySelectorAll('#mobile_menu .menu-item.menu-item-has-children > a').forEach(anchor => {
  const toggleIcon = document.createElement('span');
  toggleIcon.className = 'toggle-icon';
  anchor.appendChild(toggleIcon);
});
document.querySelectorAll('.et_mobile_menus .menu-item.menu-item-has-children > a').forEach(anchor => {
  const toggleIcon = document.createElement('span');
  toggleIcon.className = 'toggle-icons';
  anchor.appendChild(toggleIcon);
});
	
function initmenu(){
document.querySelector('.close-menu').addEventListener('click', function() {
  const mobileNav = document.querySelector('.mobile_nav');
  mobileNav.classList.remove('opened');
  mobileNav.classList.add('closed');
});
	
document.querySelectorAll('.menu-item.menu-item-has-children .toggle-icon').forEach(toggle => {
  toggle.addEventListener('click', function(event) {
    event.preventDefault();
    event.stopPropagation();
    
    this.classList.toggle('active');
    const subMenu = this.closest('.menu-item').querySelector('.sub-menu');
    if (subMenu) {
      if (subMenu.style.maxHeight) {
        subMenu.style.maxHeight = null;
      } else {
        subMenu.style.maxHeight = subMenu.scrollHeight + "px";
      }
    }
  });
});
}
	
const checkAndAppendCloseIcon = setInterval(() => {
  const mobileMenus = document.querySelectorAll('#et_mobile_nav_menu #mobile_menu');
  if (mobileMenus.length > 0) {
    mobileMenus.forEach(anchor => {
      if (!anchor.querySelector('.close-menu')) {
        const closeIcon = document.createElement('span');
        closeIcon.className = 'close-menu';
        anchor.appendChild(closeIcon);
      }
    });
	  initmenu();
    clearInterval(checkAndAppendCloseIcon);
  }
}, 10);
$('.toggle-icons').on('click', function() {	
	$(this).closest('li').find('.sub-menu').slideToggle();
	$(this).closest('li').toggleClass('active');
});	
$('.mobile_toggle_menus, .help_secion').on('click', function() {	
	$('.mobile-menu-custom').addClass('active');
	$('body').append('<div class="menuoverlay"></div>');
});	
$('.close_menu').on('click', function() {	
	$('.mobile-menu-custom').removeClass('active');
	$('body').remove('<div class="menuoverlay"></div>');
});	
$('.owl-item').on('click', function() {
        var clickedAlt = $(this).find('img').attr('alt');

        $('.woocommerce-product-gallery__image').hide();

        $('.woocommerce-product-gallery__image').each(function() {
            var galleryAlt = $(this).find('img').attr('alt');
            if (galleryAlt === clickedAlt) {
                $(this).show();
            }
        });
 });
	
	
    function handleOwlItemClick() {
       
        var $owlStage = $('.owl-stage');
        var $clickedItem = $(this);
        
        if ($owlStage.length === 0) {
            console.error('Owl stage not found');
            return;
        }
        
        var clickedIndex = $clickedItem.index();
        
        var $galleryWrapper = $('.woocommerce-product-gallery__wrapper');
        var $galleryImages = $galleryWrapper.find('.woocommerce-product-gallery__image');
        
        if ($galleryWrapper.length === 0 || $galleryImages.length === 0) {
            console.error('Gallery wrapper or images not found');
            return;
        }
                
        $galleryImages.hide();
        
        var $targetImage = $galleryImages.eq(clickedIndex);
        if ($targetImage.length) {
            $targetImage.show();
        } else {
            console.error('No gallery image found at index:', clickedIndex);
        }
    }
    $('.woocommerce-product-gallery .owl-item').on('click', handleOwlItemClick);
    $(document).on('click', '.woocommerce-product-gallery .owl-item', handleOwlItemClick);
	
$('.wp-admin.woocommerce-feature-enabled-product-block-editor select#code').selectWoo();

// $(window).scroll(function() {    
//     var scroll = $(window).scrollTop();
//     if (scroll >= 300) {
//         $("#main-header").addClass("headerfixed");
//     } else {
//         $("#main-header").removeClass("headerfixed");
//     }
// });
	
//For Sticky Headers
// let lastScrollY = window.scrollY;
// const header = document.getElementById('main-header');
// window.addEventListener('scroll', () => {
//   const currentScrollY = window.scrollY;
//   if (currentScrollY === 0) {
//     header.classList.remove('hscrollup', 'hscrolldown');
//   } else if (currentScrollY > lastScrollY && currentScrollY > 400) {
//     header.classList.add('hscrollup');
//     header.classList.remove('hscrolldown');
//   } else if (currentScrollY < lastScrollY && lastScrollY > 400) {
//     header.classList.remove('hscrollup');
//     header.classList.add('hscrolldown');
//   }
//   lastScrollY = currentScrollY;
// });
// var $menuContainer = $('.et_menu_container');
// var $body = $('body');
// var $mainArea = $('#et-main-area');
// var $mainHeader = $('#main-header');
// var scrollThreshold;
// var lastScrollTop = 0;

// function updateScrollThreshold() {
//     scrollThreshold = $menuContainer.offset().top;
// }

// function updateStickyElements() {
//     var headerHeight = $menuContainer.outerHeight();
//     var currentScrollTop = $(window).scrollTop();
//     var windowWidth = $(window).width();

//     if (windowWidth > 980) {
//         var searchHeight = $mainArea.outerHeight();

//         if (currentScrollTop > lastScrollTop) {
//             if (currentScrollTop >= scrollThreshold) {
//                 if (!$menuContainer.hasClass('sticky-header')) {
//                     $menuContainer.addClass('sticky-headers');
//                     $body.css('padding-top', headerHeight + searchHeight + 'px');
//                     $mainArea.addClass('sticky-searchbars');
//                 }
//                 $mainArea.css('top', $menuContainer.outerHeight() + 'px');
//             }
//         } else {
//             if (currentScrollTop < scrollThreshold) {
//                 $menuContainer.removeClass('sticky-header');
//                 $body.css('padding-top', '0');
//                 $mainArea.removeClass('sticky-searchbar').css('top', '');
//             } else {
//                 $mainArea.css('top', $menuContainer.outerHeight() + 'px');
//             }
//         }
//     } else {
//         if (currentScrollTop > lastScrollTop) {
//             if (currentScrollTop >= scrollThreshold) {
//                 if (!$menuContainer.hasClass('sticky-header')) {
//                     $menuContainer.addClass('sticky-header');
//                     $body.css('padding-top', headerHeight + 'px');
//                 }
//             }
//         } else {
//             if (currentScrollTop < scrollThreshold) {
//                 $menuContainer.removeClass('sticky-headers');
//                 $body.css('padding-top', '0');
//             }
//         }
//         $mainArea.removeClass('sticky-searchbar').css('top', '');
//     }

//     lastScrollTop = currentScrollTop;
// }

// function initializeStickyElements() {
//     $menuContainer.removeClass('et-fixed-header');
//     updateScrollThreshold();
//     updateStickyElements();
// }

function debounce(func, wait) {
    var timeout;
    return function() {
        var context = this, args = arguments;
        clearTimeout(timeout);
        timeout = setTimeout(function() {
            func.apply(context, args);
        }, wait);
    };
}

// $(window).on('scroll', debounce(function() {
//     updateStickyElements();
// }));

// $(window).on('resize', debounce(function() {
//     updateScrollThreshold();
//     updateStickyElements();
// }));

// $(document).ready(initializeStickyElements);

	
if (window.location.pathname.includes('/cart/')) {
    $mainArea.hide();
    $mainArea.css('height', '0');
}

	

});
jQuery(document).ready(function($) {
	var newFilters = '<li class="wc-custom-filter-1"><a href="admin.php?page=wc-orders&demand_type_filter=Handwritten+Scan+Copy">Handwritten Scan Copy</a> | </li><li class="wc-custom-filter-2"><a href="admin.php?page=wc-orders&demand_type_filter=Handwritten+Hard+Copy+Via+Courier">Handwritten Hard Copy Via Courier</a></li> | <li class="wc-custom-filter-4"><a href="admin.php?page=wc-orders&demand_type_filter=1">Assignment Not Available</a></li> | <li class="wc-custom-filter-3"><a href="admin.php?page=wc-orders&speed_post=yes">Speed Post</a></li> |';
	$('#wpbody-content ul.subsubsub .wc-failed').after(newFilters);
	
	let currentUrl = window.location.href;

    $('#wpbody-content ul.subsubsub a').each(function() {
        if (this.href === currentUrl) {
            $(this).addClass('current');
        }
    });

    $('#wpbody-content ul.subsubsub a').on('click', function() {
        $('#wpbody-content ul.subsubsub a').removeClass('current');
        $(this).addClass('current');
    });

});



