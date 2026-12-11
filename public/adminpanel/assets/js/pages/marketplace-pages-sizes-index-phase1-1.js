const phase1Data = document.getElementById("phase1-8f8784049f8f").dataset;

$(document).ready(function() {
    function applyFilters() {
        let search = $('#searchInput').val();
        let gender = $('#genderFilter').val();
        let categoryId = $('#categoryFilter').val();
        let sortBy = $('#sortFilter').val();
        
        let url = (phase1Data.v0 + '?');
        let params = [];
        
        if (search) params.push('search=' + encodeURIComponent(search));
        if (gender) params.push('gender=' + gender);
        if (categoryId) params.push('category_id=' + categoryId);
        if (sortBy && sortBy !== 'order') params.push('sort_by=' + sortBy);
        
        window.location.href = url + params.join('&');
    }

    $('#searchBtn').on('click', applyFilters);
    $('#genderFilter, #categoryFilter, #sortFilter').on('change', applyFilters);
    
    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) applyFilters();
    });

    $('#clearSearch').on('click', function() {
        $('#searchInput').val('');
        applyFilters();
    });

    if ($('#searchInput').val()) $('#clearSearch').show();
});
