                </div> <!-- End container-fluid -->
            </div> <!-- End app-content -->
        </main>
        
        <footer class="app-footer">
            <strong>Copyright &copy; <?php echo date('Y'); ?> Roomify.</strong> All rights reserved.
        </footer>
    </div> <!-- End app-wrapper -->

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/browser/overlayscrollbars.browser.es6.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.min.js"></script>
    
    <!-- ApexCharts -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.min.js" integrity="sha256-+vh8GkaU7C9/wbSLIcwq82tQ2wTf44aOHA8HlBMwRI8=" crossorigin="anonymous"></script>
    
    <script src="js/adminlte.js"></script>
    
    <script>
        const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
        const Default = {
            scrollbarTheme: 'os-theme-light',
            scrollbarAutoHide: 'leave',
            scrollbarClickScroll: true,
        };
        document.addEventListener('DOMContentLoaded', function () {
            const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);
            if (sidebarWrapper && typeof OverlayScrollbarsGlobal !== 'undefined') {
                OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                    scrollbars: {
                        theme: Default.scrollbarTheme,
                        autoHide: Default.scrollbarAutoHide,
                        clickScroll: Default.scrollbarClickScroll,
                    },
                });
            }
        });

        // --- Visitors Chart Logic (If data exists) ---
        if (typeof chartLabels !== 'undefined' && typeof chartData !== 'undefined') {
            const visitors_chart_options = {
                series: [{
                    name: 'Page Views',
                    data: chartData
                }],
                chart: {
                    height: 250,
                    type: 'area',
                    toolbar: { show: false },
                },
                colors: ['#0d6efd'],
                stroke: { curve: 'smooth' },
                grid: {
                    borderColor: '#e7e7e7',
                    row: { colors: ['#f3f3f3', 'transparent'], opacity: 0.5 },
                },
                xaxis: {
                    categories: chartLabels,
                },
            };

            const visitors_chart = new ApexCharts(
                document.querySelector('#visitors-chart'),
                visitors_chart_options
            );
            visitors_chart.render();
        }

        // --- Revenue Chart Logic ---
        if (typeof revenueLabels !== 'undefined' && typeof revenueData !== 'undefined') {
            const revenue_chart_options = {
                series: [{
                    name: 'Revenue (₹)',
                    data: revenueData
                }],
                chart: {
                    height: 250,
                    type: 'area',
                    toolbar: { show: false },
                },
                colors: ['#198754'], // Green for revenue
                stroke: { curve: 'smooth' },
                dataLabels: { enabled: false },
                grid: {
                    borderColor: '#e7e7e7',
                    row: { colors: ['#f3f3f3', 'transparent'], opacity: 0.5 },
                },
                xaxis: {
                    categories: revenueLabels,
                },
            };
            const revenue_chart = new ApexCharts(
                document.querySelector('#revenue-chart'),
                revenue_chart_options
            );
            revenue_chart.render();
        }

        // --- Revenue Chart Logic ---
        if (typeof revenueLabels !== 'undefined' && typeof revenueData !== 'undefined') {
            const revenue_chart_options = {
                series: [{
                    name: 'Revenue (₹)',
                    data: revenueData
                }],
                chart: {
                    height: 250,
                    type: 'area',
                    toolbar: { show: false },
                },
                colors: ['#198754'], // Green for revenue
                stroke: { curve: 'smooth' },
                dataLabels: { enabled: false },
                grid: {
                    borderColor: '#e7e7e7',
                    row: { colors: ['#f3f3f3', 'transparent'], opacity: 0.5 },
                },
                xaxis: {
                    categories: revenueLabels,
                },
            };
            const revenue_chart = new ApexCharts(
                document.querySelector('#revenue-chart'),
                revenue_chart_options
            );
            revenue_chart.render();
        }

        // --- Tickets Chart Logic ---
        if (typeof ticketLabels !== 'undefined' && typeof ticketData !== 'undefined') {
            const ticket_chart_options = {
                series: ticketData,
                labels: ticketLabels,
                chart: {
                    type: 'donut',
                    height: 250,
                },
                colors: ['#dc3545', '#198754'],
                legend: {
                    position: 'bottom'
                }
            };
            const ticket_chart = new ApexCharts(
                document.querySelector('#tickets-chart'),
                ticket_chart_options
            );
            ticket_chart.render();
        }
    </script>
</body>
</html>
