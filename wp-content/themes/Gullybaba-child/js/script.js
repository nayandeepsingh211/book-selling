jQuery('.owl-carousel').each(function ($) {
  var $carousel = jQuery(this);
  $carousel.owlCarousel({
      dots: $carousel.data("dots"),
      slideBy: $carousel.data("slideby"),
      center: $carousel.data("center"),
      loop: $carousel.data("loop"),
      margin: $carousel.data("margin"),
      nav: $carousel.data("nav"),
      autoplay: $carousel.data("autoplay"),
      autoplayTimeout: $carousel.data("autoplayTimeout"),
      autoplayHoverPause: true,
	  lazyLoad:true,
      navText: ['<span class="et-pb-icon">4</span>', '<span class="et-pb-icon">5</span>'],
      responsive: {
          0: {
              items: $carousel.data("mobile"),
              margin: $carousel.data("mmargin"),
          },
          767: {
              items: $carousel.data("tab"),
              margin: $carousel.data("tmargin"),
          },
          1200: {
              items: $carousel.data("desktop"),
              margin: $carousel.data("dmargin"),
          }
      }
  });
});
jQuery(document).ready(function ($) {
setTimeout(function() {
  jQuery('.flex-control-nav.flex-control-thumbs').addClass('owl-carousel');
  jQuery('.flex-control-nav.flex-control-thumbs').owlCarousel({
    loop: false,
    margin: 20,
    nav: true,
// 	lazyLoad:true,
    navText: ['<span class="et-pb-icon">4</span>', '<span class="et-pb-icon">5</span>'],
    autoplay: false,
    autoplayTimeout:3000,
    autoplayHoverPause: true,
    responsive: {
      0: {
        items: 3
      },
      600: {
        items: 4
      },
      1000: {
        items:5
      }
    }
  });
}, 1000);

jQuery('.last-viewed-products .products.columns-3').addClass('owl-carousel');
jQuery('.last-viewed-products .products.columns-3').owlCarousel({
  loop: true,
  margin:0,
  items: 1,
  lazyLoad:true,	
  nav: true,
  navText: ['<span class="et-pb-icon">4</span>', '<span class="et-pb-icon">5</span>'],
  autoplay: true,
  autoplayTimeout:3000,
  autoplayHoverPause: true,
});



jQuery('.four_img_blocks .et_pb_column .et_pb_text_inner p').addClass('addReadMore showlesscontent');
function AddReadMore() {
  var carLmt = 180;
  var readMoreTxt = "...Read Full";
  var readLessTxt = "...Read Less";
  jQuery(".addReadMore").each(function() {
      if (jQuery(this).find(".firstSec").length)
          return;
      var allstr = $(this).text();
      if (allstr.length > carLmt) {
          var firstSet = allstr.substring(0, carLmt);
          var secdHalf = allstr.substring(carLmt, allstr.length);
          var strtoadd = firstSet + "<span class='SecSec'>" + secdHalf + "</span><span class='readMore' title='Click to Show More'>" + readMoreTxt + "</span><span class='readLess' title='Click to Show Less'>" + readLessTxt + "</span>";
          jQuery(this).html(strtoadd);
      }

  });
  jQuery(document).on("click", ".readMore,.readLess", function() {
      jQuery(this).closest(".addReadMore").toggleClass("showlesscontent showmorecontent");
  });
}
jQuery(function() {
  AddReadMore();
});
jQuery(document).on("click", ".toggle_menu", function() {
  jQuery('#mobile_menu').slideToggle("slow");
  if (jQuery('.mobile_nav').hasClass('closed')) {
      jQuery('.mobile_nav').addClass('opened');
      jQuery('.mobile_nav').removeClass('closed');
  } 
  else {
      jQuery('.mobile_nav').removeClass('opened');
      jQuery('.mobile_nav').addClass('closed');
  }
});
jQuery(document).on("click", ".btt", function() {
  window.scrollTo({top: 0, behavior: 'smooth'});
});
jQuery(document).on("click", ".cartdropdown .widgettitle", function() {
  $('.cartdropdown').removeClass('activecart');
});
jQuery(document).on("click", ".cartdata", function() {
$('.cartdropdown').addClass('activecart');
});
jQuery(window).scroll(function() { 
jQuery('#page-container').attr("style", "");
  var scroll = $(window).scrollTop();

  if (scroll >= 500) {
      jQuery(".btt").addClass("active");
  } else {
      jQuery(".btt").removeClass("active");
  }
});
jQuery(window).on('scroll resize', function() { 
var hh = jQuery('#main-header').outerHeight();
  var scroll = jQuery(window).scrollTop();
  if (scroll >= 700) {
      jQuery(".container.filterbox").addClass("fixed");
  jQuery(".container.filterbox").css("top", hh);
  } else {
      jQuery(".container.filterbox").removeClass("fixed");
  jQuery(".container.filterbox").css("top", "0");
  }
});
jQuery('#page-container').attr("style", "");

const accordion = document.querySelectorAll('#sidebar .et_pb_widget');
  
 const accordions = document.querySelectorAll('.et_pb_widget');
  
  accordions.forEach(function(accordion) {
    const title = accordion.querySelector('h4');
    const content = accordion.querySelector('ul');
    
    title.addEventListener('click', function() {
    title.classList.toggle('opened');
      content.classList.toggle('active');
    });
  });
jQuery("input[name='programsearch']").on("keyup", function() {
var value = $(this).val().toLowerCase();
jQuery(".filter_course_1 .single_cat").filter(function() {
  jQuery(this).toggle($(this).find('.cattitle>span').text().toLowerCase().indexOf(value) > -1);
});
});
jQuery("input[name='programsearchs']").on("keyup", function() {
var value = $(this).val().toLowerCase();
console.log(value);
jQuery(".filter_course_2 .single_cat").filter(function() {
  jQuery(this).toggle($(this).find('.cattitle>span').text().toLowerCase().indexOf(value) > -1);
});
});
jQuery(".ss-faq-serch-input").on("keyup", function() {
var value = $(this).val().toLowerCase();
jQuery(".faq-filters .et_pb_toggle").filter(function() {
  jQuery(this).toggle($(this).find('.et_pb_toggle_title').text().toLowerCase().indexOf(value) > -1);
});
});	
jQuery(".cbcshelpbooks").hide();
jQuery(".custom-tabs a").on("click", function() {
jQuery(this).addClass('active').siblings().removeClass('active');
var id = $(this).attr('id');
if(id=='cbcshelpbooks') {
  jQuery('.cbcshelpbooks').show();
  jQuery('.helpbooks').hide();
}
else {
  jQuery('.helpbooks').show();
  jQuery('.cbcshelpbooks').hide();
}

});
var intervalId = setInterval(function () {
if (jQuery('.branding').is(':visible')) {
  clearInterval(intervalId);
  jQuery('.branding').remove();
  jQuery('.branding').hide();
}
}, 0.001);

const listItems = document.querySelectorAll('.product_cat-ignou-combos .variable-item');

listItems.forEach(item => {
  item.addEventListener('click', () => {
    const selectedValue = item.getAttribute('data-value');

    listItems.forEach(otherItem => {
      if (otherItem !== item && otherItem.getAttribute('data-value') === selectedValue) {
        otherItem.click();
      }
    });
  });
});
});	
jQuery(document).ready(function($) {
  $('body').on('added_to_cart', function() {
      $('.cartdropdown').addClass('activecart');
  });
$(document).on( 'click', 'button.plus, button.minus', function() {
var qty = $( this ).parent( '.quantity' ).find( '.qty' );
var val = parseFloat(qty.val());
var max = parseFloat(qty.attr( 'max' ));
var min = parseFloat(qty.attr( 'min' ));
var step = parseFloat(qty.attr( 'step' ));
if ( $( this ).is( '.plus' ) ) {
  if ( max && ( max <= val ) ) {
  qty.val( max ).change();
  } else {
  qty.val( val + step ).change();
  }
} else {
  if ( min && ( min >= val ) ) {
  qty.val( min ).change();
  } else if ( val > 1 ) {
  qty.val( val - step ).change();
  }
}
});
$(document).on('submit','form.search_list',function(e){
  e.preventDefault();
  var buytype = $('.buytype option:selected').val();
  var buydegree = $('.buydegree option:selected').val();
  var buysubject = $('.buysubject option:selected').val();
  var buycode = $('.buycode option:selected').val();
  
  if(buytype==="" || buytype==="0" || buytype==="null") {
     alert('Please select what you want to buy?');
  }
  else if(buydegree==='' || buydegree==='0' || buydegree==='null') {
     alert('Please select degree.');
  }

  else if(buycode==='' || buycode==='0' || buycode==='null') {
     alert('Please select your subject/book code.');
  }
  else {
    window.location.href = buycode;
  }		
});
function onSubjectFilterChange() {
      $('.code_filter').off('change', onCodeFilterChange)
                       .val('0').trigger('change')
                       .on('change', onCodeFilterChange);
  }

  function onCodeFilterChange() {
      $('.subject_filter').off('change', onSubjectFilterChange)
                          .val('0').trigger('change') 
                          .on('change', onSubjectFilterChange);
  }

  $('.subject_filter').on('change', onSubjectFilterChange);
  $('.code_filter').on('change', onCodeFilterChange);

  $('.subjectfilter').on('submit', function(event) {
      event.preventDefault();
  });
$('.codefilter').on('submit', function(event) {
      event.preventDefault();
  });
$('.last_view_products').on('click', function(event) {
  var txt = $(this).text();
      $('.last-viewed-products').toggleClass('active');
  $(this).toggleClass('active');
  if(txt === 'Your Last Viewed Product') {
    $(this).html('<span class="et-pb-icon">M</span>');
  }
  else {
    $(this).text('Your Last Viewed Product');
  }
  });
$('.advancesearchpro>a>.ma_icon').on('click', function(event) {
  var txt = $('.advancesearchpro>a>.ma_icon>span').text();
      $('.advancesearch').slideToggle('slow');
  if(txt === 'U') {
    $('.advancesearchpro>a>.ma_icon>span').text('M');
  }
  else {
    $('.advancesearchpro>a>.ma_icon>span').text('U');
  }
  });
if ( window.history.replaceState ) {
  window.history.replaceState( null, null, window.location.href );
}
$('.closevideopopup').click(function() {
  $('.video_poup').removeClass('active');
  vidsrc = $(this).parent().find('iframe').attr('src');
  $(this).parent().find('iframe').attr('src',vidsrc);
});
$('.video_id').click(function() {
  $('.video_poup').addClass('active');
  var id = $(this).data('id');
  console.log(id);
  $('.video_poup iframe').attr('src', 'https://www.youtube.com/embed/'+id);
});



  var $ul = $('.category-listing .products.columns-4');
  var $items = $ul.find('li');
  $items.sort(function(a, b) {
    var classA = $(a).attr('class');
    var classB = $(b).attr('class');
    return classA.localeCompare(classB);
  });
  $ul.empty().append($items);







var assignmentTypeElement = document.getElementById('pa_assignment-type');
if (assignmentTypeElement) {
  assignmentTypeElement.addEventListener('change', function() {
      var sessionSelect = document.getElementById('pa_assignment-session');
      var mediumSelect = document.getElementById('pa_languages');
      sessionSelect.selectedIndex = 0;
      mediumSelect.selectedIndex = 0;
  });
}
setTimeout(function() {
  $('label[for="radio-control-wc-payment-method-options-cod"]').parent().addClass('codoption');
}, 4000);

});
var b = document.getElementsByTagName("BODY")[0];  

b.addEventListener("mousemove", function(event) {
parallaxed(event);

});
function parallaxed(e) {
    var amountMovedX = (e.clientX * -0.3 / 8);
    var amountMovedY = (e.clientY * -0.3 / 8);
    var x = document.getElementsByClassName("parallaxed");
    var i;
    for (i = 0; i < x.length; i++) {
      x[i].style.transform='translate(' + amountMovedX + 'px,' + amountMovedY + 'px)'
    }
}

jQuery('#profile_Phone_field .woocommerce-input-wrapper').append('<button class="otpButton" id="sendOTP" type="button">Send OTP</button>');
jQuery('#profile_Enter_field .woocommerce-input-wrapper').append('<button class="otpButton" id="verify_otp_button" type="button">Verify OTP</button>');
jQuery("#profile_username_field").hide();
jQuery(".register-form input[type=submit]").hide();

document.addEventListener("DOMContentLoaded", function() {
    if (userStatus.isLoggedIn === 'true') {
       jQuery("#profile_Phone_field input").val(1000);
       jQuery("#profile_Enter_field input").val(1000);
       jQuery("#profile_Phone_field").hide();
       jQuery("#profile_Enter_field").hide();
    }
});


jQuery("#profile_Phone_field #sendOTP").on('click', function(e) {
      e.preventDefault();
      var email = jQuery('#profile_email').val();
      var mobile = jQuery('#profile_Phone').val();
    
      if (email && mobile) {
          jQuery.ajax({
              url: ajax_object.ajax_url,
              type: 'POST',
              data: {
                  action: 'send_otp',
                  email: email,
                  mobile: mobile,
              },
              beforeSend:function() {
                 jQuery(".loader-container").show();
                 jQuery(".loader").show();
              },
              success: function(response) {
                  //console.log(response);
                  var responseData = JSON.parse(response);
                  alert(responseData.message);
                  jQuery("#otp").attr("disabled", false); 
                  jQuery(".loader-container").hide();
                  jQuery(".loader").hide();
              },
              error: function(error) {
                  alert('Failed to send OTP!');
              }
          });
      } else {
          alert('Please enter both email and mobile number.');
      }
});


// $('#verify_otp_button').on('click', function(e) {
//       e.preventDefault();
//       var otp = $('#otp').val();
    
//       if (otp) {
//           $.ajax({
//               url: ajax_object.ajax_url,
//               type: 'POST',
//               data: {
//                   action: 'verify_otp',
//                   otp: otp,
//               },
//               success: function(response) {
//                   var responseData = JSON.parse(response);
//                   if (responseData.status === 'success') {
// 					  alert('OTP verified successfully!');
//                       $("#profile_first_name_field").show();
//                       $("#profile_last_name_field").show();
//                       $("#profile_password_field").show();
//                       $("#profile_terms_field").show();
//                       $("#profile_username_field").show();
//                       $(".yith-wcaf-registration-form input[type=submit]").show();
                      
//                       $("#profile_Enter").attr('disabled', 'disabled');
//                       $("#profile_Phone").attr("disabled", 'disabled');
//                       $("#profile_email").attr('readonly', true);
//                       $("#verify_otp_button").attr('disabled', 'disabled');
//                       $("#sendOTP").attr('disabled', 'disabled');
					
//                   }
//               },
//               error: function(error) {
//                   alert('Failed to verify OTP!');
//               }
//           });
//       } else {
//           alert('Please enter the OTPs.');
//       }
// });
  
  


