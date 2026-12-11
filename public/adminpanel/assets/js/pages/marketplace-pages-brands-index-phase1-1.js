const phase1Data = document.getElementById("phase1-88d6d114eb22").dataset;

        $(document).ready(function() {
            $('#searchBtn').on('click', function() {
                let search = $('#searchInput').val();
                let categoryId = $('#categoryFilter').val();
                let featured = $('#featuredFilter').val();
                window.location.href = (phase1Data.v0 + '?search=') + search +
                    '&category_id=' + categoryId + '&featured=' + featured;
            });

            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) $('#searchBtn').click();
            });

            $('#clearSearch').on('click', function() {
                $('#searchInput').val('');
                $('#searchBtn').click();
            });

            $('#categoryFilter, #featuredFilter').on('change', function() {
                $('#searchBtn').click();
            });

            if ($('#searchInput').val()) $('#clearSearch').show();
        });
    