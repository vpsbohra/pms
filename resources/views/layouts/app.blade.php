<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- plugins:css -->
    <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/vendors/feather/feather.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/vendors/ti-icons/css/themify-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/vendors/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/vendors/mdi/css/materialdesignicons.min.css') }}">
    <!-- endinject -->

    <!-- Plugin css for this page -->
    <!-- <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/vendors/datatables.net-bs5/dataTables.bootstrap5.css') }}"> -->
    <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/vendors/ti-icons/css/themify-icons.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('dashboard_assets/assets/js/select.dataTables.min.css') }}">
    <!-- End plugin css for this page -->

    <!-- inject:css -->
    <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard_assets/assets/css/kanban.css') }}">
    <!-- endinject -->

    <link rel="shortcut icon" href="{{ asset('dashboard_assets/assets/images/favicon.png') }}">
 <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"> -->
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
</head>

<body>
    <div class="container-scroller">
        @include('layouts.partials._navbar')
        
        <div class="container-fluid page-body-wrapper">
            @include('layouts.partials._sidebar')
            <div class="main-panel">
                <div class="content-wrapper">
                    {{ $slot }}
                </div>
            @include('layouts.partials._footer')
        </div>
    </div>

<script>
// Custom JS to handle toggle of submenu

document.addEventListener('DOMContentLoaded', function() {
  const usersMenu = document.getElementById('users-menu');
  const toggle = usersMenu.querySelector('.toggle-title');

  toggle.addEventListener('click', function() {
    usersMenu.classList.toggle('open');
  });

  // Optional: close other open menus if you have more than one
  // e.g., if you want only one open at a time
});

</script>
    <!-- plugins:js -->
    <script src="{{ asset('dashboard_assets/assets/vendors/js/vendor.bundle.base.js') }}"></script>
    <!-- endinject -->

    <!-- Plugin js for this page -->
    <script src="{{ asset('dashboard_assets/assets/vendors/chart.js/chart.umd.js') }}"></script>
    <!-- <script src="{{ asset('dashboard_assets/assets/vendors/datatables.net/jquery.dataTables.js') }}"></script>
    <script src="{{ asset('dashboard_assets/assets/vendors/datatables.net-bs5/dataTables.bootstrap5.js') }}"></script> -->
    <script src="{{ asset('dashboard_assets/assets/js/dataTables.select.min.js') }}"></script>
    <!-- End plugin js for this page -->

    <!-- inject:js -->
    <script src="{{ asset('dashboard_assets/assets/js/off-canvas.js') }}"></script>
    <script src="{{ asset('dashboard_assets/assets/js/template.js') }}"></script>
    <script src="{{ asset('dashboard_assets/assets/js/settings.js') }}"></script>
    <script src="{{ asset('dashboard_assets/assets/js/todolist.js') }}"></script>
    <!-- endinject -->

    <!-- Custom js for this page-->
    <script src="{{ asset('dashboard_assets/assets/js/jquery.cookie.js') }}" type="text/javascript"></script>
    <script src="{{ asset('dashboard_assets/assets/js/dashboard.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script src="{{ asset('dashboard_assets/assets/js/kanban.js') }}"></script>
</body>

</html>
