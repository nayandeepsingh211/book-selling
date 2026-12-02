jQuery(document).ready(function ($) {
    'use strict';
    let awcdp_recalculate_modal = {
        target : 'awcdp-recalculate-deposit-modal',
        init : function(){
            $( document.body )
                .on( 'wc_backbone_modal_loaded', this.backbone.init )
                .on( 'wc_backbone_modal_response', this.backbone.response );
        },
        blockOrderItems: function() {
            $( '#woocommerce-order-items' ).block({
                message: null,
                overlayCSS: {
                    background: '#fff',
                    opacity: 0.6
                }
            });
        },
        unblockOrderItems: function() {
            $( '#woocommerce-order-items' ).unblock();
        },
        backbone : {
            init: function( e, target ) {
                if(target === awcdp_recalculate_modal.target ){
                    $.each($('.awcdp_calculator_modal_row'), function (index, row) {
                        let enabled = $($(row).find('input.awcdp_enable_deposit'));
                        let deposit_amount = $($(row).find('input.awcdp_deposits_deposit_amount'));
                        let payment_plan = $($(row).find('select.awcdp_deposits_payment_plan')).select2();
                        let amount_type = $($(row).find('select.awcdp_deposits_deposit_amount_type'));
                        enabled.on('change', function () {
                            if ($(this).is(':checked')) {
                                $(row).find(':input:not(.awcdp_enable_deposit)').removeAttr('disabled');
                            } else {
                                $(row).find(':input:not(.awcdp_enable_deposit)').attr('disabled','disabled');
                            }
                        });
                        //one time exec
                        if(amount_type.val() !== 'payment_plan') payment_plan.next().addClass('awcdp-hidden');
                        amount_type.on('change',function(){
                            if($(this).val() === 'payment_plan'){
                                payment_plan.next().removeClass('awcdp-hidden');
                                deposit_amount.addClass('awcdp-hidden');
                            }else {
                                payment_plan.next().addClass('awcdp-hidden');
                                deposit_amount.removeClass('awcdp-hidden');
                            }
                        });
                    });
                }
            },
            response: function( e, target,form_data ) {
                if(target === awcdp_recalculate_modal.target ){
                    awcdp_recalculate_modal.blockOrderItems();
                    let data = {
                            action: 'awcdp_deposits_recalculate_deposit',
                            order_id: woocommerce_admin_meta_boxes.post_id,
                            security: woocommerce_admin_meta_boxes.order_item_nonce,
                            order_items: form_data
                        };
                        $.ajax({
                            url: woocommerce_admin_meta_boxes.ajax_url,
                            data: data,
                            type: 'POST',
                            success: function (response) {
                                if (response.success) {
                                    awcdp_recalculate_modal.unblockOrderItems();
                                    // location.reload();
                                    $('#_order_deposit').remove();
                                    location.reload();
                                }
                            }
                        });
                }
            }
        }
    };
    awcdp_recalculate_modal.init();
});
