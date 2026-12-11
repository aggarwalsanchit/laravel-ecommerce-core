const phase1Data = document.getElementById("phase1-13de6813e390").dataset;

$(document).ready(function() {
    $('#searchBtn').on('click', function() {
        let search = $('#searchInput').val();
        let parentId = $('#parentFilter').val();
        window.location.href = (phase1Data.v0 + '?search=') + search + '&parent_id=' + parentId;
    });

    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) $('#searchBtn').click();
    });

    $('#clearSearch').on('click', function() {
        $('#searchInput').val('');
        $('#searchBtn').click();
    });

    $('#parentFilter').on('change', function() {
        $('#searchBtn').click();
    });

    if ($('#searchInput').val()) $('#clearSearch').show();
});
