const phase1Data = document.getElementById("phase1-8ea09ec0a133").dataset;

$(document).ready(function() {
    // Search functionality
    $('#searchBtn').on('click', function() {
        applyFilters();
    });

    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) {
            applyFilters();
        }
    });

    $('#clearSearch').on('click', function() {
        $('#searchInput').val('');
        applyFilters();
    });

    $('#featuredFilter, #popularFilter').on('change', function() {
        applyFilters();
    });

    function applyFilters() {
        let search = $('#searchInput').val();
        let featured = $('#featuredFilter').val();
        let popular = $('#popularFilter').val();
        
        let url = (phase1Data.v0 + '?');
        let params = [];
        
        if (search) params.push('search=' + encodeURIComponent(search));
        if (featured) params.push('featured=' + featured);
        if (popular) params.push('popular=' + popular);
        
        window.location.href = url + params.join('&');
    }

    // Show clear button if search exists
    if ($('#searchInput').val()) {
        $('#clearSearch').show();
    }
});
