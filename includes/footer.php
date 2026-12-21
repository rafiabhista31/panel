    </div>
    <!-- End of .container-fluid -->

</div>
<!-- End of Main Content -->

</div>
<!-- End of Content Wrapper -->

</div>
<!-- End of Page Wrapper -->

<!-- Scroll to Top Button-->
<a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
</a>

<!-- Bootstrap core JavaScript-->
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery/jquery.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<!-- Core plugin JavaScript-->
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery-easing/jquery.easing.min.js"></script>

<!-- Custom scripts for all pages-->
<script src="<?= BASE_URL ?>/RuangAdmin-master/js/ruang-admin.min.js"></script>

<script>
// Sidebar toggle
$("#sidebarToggle, #sidebarToggleTop").on("click", function (e) {
    $("body").toggleClass("sidebar-toggled");
    $(".sidebar").toggleClass("toggled");
    if ($(".sidebar").hasClass("toggled")) {
        $(".sidebar .collapse").collapse("hide");
    }
});

// Scroll to top button
$(window).scroll(function () {
    if ($(this).scrollTop() > 100) {
        $(".scroll-to-top").fadeIn();
    } else {
        $(".scroll-to-top").fadeOut();
    }
});

// Smooth scrolling using jQuery easing
$(document).on("click", "a.scroll-to-top", function (e) {
    var $anchor = $(this);
    $("html, body").stop().animate({
        scrollTop: ($($anchor.attr("href")).offset().top)
    }, 1000, "easeInOutExpo");
    e.preventDefault();
});

// Auto-dismiss alerts
setTimeout(function () {
    $(".alert-dismissible").fadeTo(500, 0).slideUp(500, function () {
        $(this).remove();
    });
}, 4000);
</script>

</body>
</html>
