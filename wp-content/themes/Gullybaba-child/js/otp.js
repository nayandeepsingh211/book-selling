jQuery(document).ready(function ($) {
//   $(".register .woocommerce-form-row").css('display', 'none');
//   $(".register .form-row-first").css('display', 'none');
//   $(".register .form-row-last").css('display', 'none');
  jQuery("#reg_billing_phone").keypress(function (e) {
   var length = jQuery(this).val().length;
   if(length > 9) {
      return false;
   } else if(e.which != 8 && e.which != 0 && (e.which < 48 || e.which > 57)) {
      return false;
   } else if((length == 0) && (e.which == 48)) {
      return false;
   }
  });
  jQuery(document).ready(function($) {
      $('#sendOtpButton').on('click', function(e) {
          e.preventDefault();
          var email = $('#billing_email').val();
          var mobile = $('#billing_phone').val();
  
          if (email && mobile) {
              $.ajax({
                  url: otp_ajax_object.ajax_url,
                  type: 'POST',
                  data: {
                      action: 'send_otp',
                      email: email,
                      mobile: mobile,
                  },
                  beforeSend:function() {
                     $(".loader-container").show();
                     $(".loader").show();
                  },
                  success: function(response) {
                      var responseData = JSON.parse(response);
                      alert(responseData.message);
                      jQuery("#otp").attr("disabled", false); 
                      $(".loader-container").hide();
                      $(".loader").hide();
                  },
                  error: function(error) {
                      alert('Failed to send OTP!');
                  }
              });
          } else {
              alert('Please enter both email and mobile number.');
          }
      });
  });



  $('#verify_otp_button').on('click', function(e) {
      e.preventDefault();
      var otp = $('#otp').val();

      if (otp) {
          $.ajax({
              url: otp_ajax_object.ajax_url,
              type: 'POST',
              data: {
                  action: 'verify_otp',
                  otp: otp,
              },
              beforeSend:function() {
                 $(".loader-container").show();
                 $(".loader").show();
              },
              success: function(response) {
                  var responseData = JSON.parse(response);
                  if (responseData.status === 'success') {
                      $(".register .woocommerce-form-row").css('display', 'block');
                      $(".register .form-row-first").css('display', 'block');
                      $(".register .form-row-last").css('display', 'block');
                      
                      jQuery("#otp").attr("disabled", 'disabled');
                    //   $("#billing_phone").attr('disabled', 'disabled');
                      $("#billing_email").attr('readonly', 'readonly');
                      $("#verify_otp_button").attr('disabled', 'disabled');
                      $("#sendOtpButton").attr('disabled', 'disabled');
                    var bilemail = $("#billing_email").val();
                      if(bilemail != ''){
                        $('#reg_email').val(bilemail); 
                      }
                      $('.otp_form').css('display','none');
                      $('.otp-form-fields').css('display','none');
                      $(".loader-container").hide();
                      $(".loader").hide();
                  } else {
                      alert('Invalid OTP!');
                  }
              },
              error: function(error) {
                  alert('Failed to verify OTP!');
              }
          });
      } else {
          alert('Please enter the OTP.');
      }
  });

});