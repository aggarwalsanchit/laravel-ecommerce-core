<script>
(function () {
    const base = @json(route('admin.'.$catalogReviewKind.'.requests'));
    const bulkUrl = @json(route('admin.'.$catalogReviewKind.'.requests.bulk-action'));
    const token = @json(csrf_token());
    async function review(action, id, ids) {
        const isDelete = action === 'delete';
        const result = await Swal.fire({
            title: (action === 'approve' ? 'Accept' : action === 'reject' ? 'Reject' : 'Delete') + (ids ? ' selected requests?' : ' request?'),
            input: isDelete ? undefined : 'textarea',
            inputLabel: isDelete ? undefined : 'Review note (required, visible to vendor)',
            inputAttributes: {maxlength: 500},
            inputValidator: value => !isDelete && (!value || !value.trim() || value.length > 500) ? 'Enter a review note of up to 500 characters.' : undefined,
            showCancelButton: true, confirmButtonText: 'Confirm', icon: 'question'
        });
        if (!result.isConfirmed) return;
        const data = new URLSearchParams({_token: token, admin_notes: String(result.value || '').trim()});
        if (ids) { data.set('action', action); data.set('request_ids', JSON.stringify(ids)); }
        try {
            const response = await fetch(ids ? bulkUrl : base + '/' + encodeURIComponent(id) + '/' + action, {
                method: 'POST', headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, body: data
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) throw new Error(payload.message || 'Request could not be processed.');
            await Swal.fire({icon: payload.errors && payload.errors.length ? 'warning' : 'success', text: payload.message});
            location.reload();
        } catch (error) { await Swal.fire({icon:'error', text:error.message}); }
    }
    window.approveRequest = id => review('approve', id);
    window.showRejectModal = id => review('reject', id);
    window.bulkRequestAction = action => {
        const ids = Array.from(document.querySelectorAll('.request-checkbox:checked'), el => Number(el.value));
        if (!ids.length) return Swal.fire({icon:'warning', text:'Select at least one request.'});
        return review(action, null, ids);
    };
})();
</script>
