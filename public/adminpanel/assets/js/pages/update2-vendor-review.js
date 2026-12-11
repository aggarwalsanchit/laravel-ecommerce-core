const reviewConfig=()=>JSON.parse(document.querySelector('[data-update2-vendor-review]').dataset.update2VendorReview);
let thirdPartyRate=reviewConfig().rate;
function updateCommissionField(){const own=$('#newVendorType').val()==='own_store';$('#newCommissionRate').val(own?0:thirdPartyRate).prop('disabled',own);$('#ownStoreNotice').toggleClass('d-none',!own);}
$(document).on('input','#newCommissionRate',function(){if($('#newVendorType').val()==='third_party')thirdPartyRate=this.value;});
$(document).on('change','#newVendorType',updateCommissionField);
document.addEventListener('panel:region-updated',()=>{thirdPartyRate=reviewConfig().rate;updateCommissionField();});
$(updateCommissionField);
function reviewAction(key,payload,confirm){return window.PanelAjax.mutate({url:reviewConfig()[key],payload,confirm,button:document.activeElement?.matches('button')?document.activeElement:null});}
function changeVendorType(){return reviewAction('change-type',{vendor_type:$('#newVendorType').val(),commission_rate:$('#newVendorType').val()==='own_store'?0:$('#newCommissionRate').val()},'Change store type?');}
function showReviewModal(prefix,id,name,field){const c=reviewConfig();$('#'+prefix+'ShopId').val(id??c.shopId);$('#'+prefix+'ShopName').val(name??c.shopName);$('#'+field).val('');bootstrap.Modal.getOrCreateInstance(document.getElementById(prefix+'Modal')).show();}
function showApproveModal(id,name){showReviewModal('approve',id,name,'verificationNotes');}
function showRejectModal(id,name){showReviewModal('reject',id,name,'rejectionReason');}
function showSuspendModal(id,name){showReviewModal('suspend',id,name,'suspensionReason');}
function requiredReview(field){const value=$('#'+field).val()?.trim();if(!value){PanelNotify.show('warning','Please enter the required review note.');document.getElementById(field)?.focus();}return value;}
function confirmApprove(){const note=requiredReview('verificationNotes');if(note)return reviewAction('approve',{verification_notes:note,products_require_approval:$('#approveProductPolicy').val()});}
function confirmReject(){const note=requiredReview('rejectionReason');if(note)return reviewAction('reject',{verification_notes:note});}
function confirmSuspend(){const note=requiredReview('suspensionReason');if(note)return reviewAction('suspend',{reason:note});}
function reactivateShop(){return reviewAction('reactivate',{},'Reactivate this shop?');}
    function sendMessage() {
        let shopId = $('#messageShopId').val();
        let type = $('#messageType').val();
        let message = $('#messageText').val();

        if (!message) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Message',
                text: 'Please enter a message.'
            });
            return;
        }

        Swal.fire({
            title: 'Sending...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.ajax({
            url: reviewConfig()['send-message'],
            type: 'POST',
            headers: { 'Accept': 'application/json' },
            data: {
                _token: reviewConfig().csrf,
                type: type,
                message: message
            },
            success: function(response) {
                if (response.success) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('messageModal')).hide();
                    $('#messageText').val('');
                    Swal.fire({
                        icon: 'success',
                        title: 'Sent!',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message
                    });
                }
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join(' ') : (xhr.responseJSON?.message || 'Something went wrong.')
                });
            }
        });
    }

    function showMessageModal(shopId, shopName) {
        $('#messageShopId').val(shopId);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('messageModal')).show();
    }


const reviewActions={showApproveModal,showRejectModal,showSuspendModal,reactivateShop,changeVendorType,confirmApprove,confirmReject,confirmSuspend,sendMessage};
document.addEventListener("click",event=>{const button=event.target.closest("[data-review-action]");if(button&&reviewActions[button.dataset.reviewAction])reviewActions[button.dataset.reviewAction]();});
