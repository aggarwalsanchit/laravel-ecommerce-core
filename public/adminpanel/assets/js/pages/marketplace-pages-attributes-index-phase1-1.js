const phase1Data = document.getElementById("phase1-0979b992a3ee").dataset;

$(document).ready(function() {
    function applyFilters() {
        let search = $('#searchInput').val();
        let type = $('#typeFilter').val();
        let categoryId = $('#categoryFilter').val();
        let groupId = $('#groupFilter').val();
        let sortBy = $('#sortFilter').val();
        
        let url = (phase1Data.v0 + '?');
        let params = [];
        
        if (search) params.push('search=' + encodeURIComponent(search));
        if (type) params.push('type=' + type);
        if (categoryId) params.push('category_id=' + categoryId);
        if (groupId) params.push('group_id=' + groupId);
        if (sortBy && sortBy !== 'order') params.push('sort_by=' + sortBy);
        
        window.location.href = url + params.join('&');
    }

    $('#searchBtn').on('click', applyFilters);
    $('#typeFilter, #categoryFilter, #groupFilter, #sortFilter').on('change', applyFilters);
    
    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) applyFilters();
    });

    $('#clearSearch').on('click', function() {
        $('#searchInput').val('');
        applyFilters();
    });

    if ($('#searchInput').val()) $('#clearSearch').show();
});
