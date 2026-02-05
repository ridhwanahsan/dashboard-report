jQuery(document).ready(function ($) {

    // Initialize Color Picker
    $('.dr-color-picker').wpColorPicker();

    // Toggle Custom Color Fields
    function toggleCustomColors() {
        var selectedScheme = $('select[name="dashboard_report_color_scheme"]').val();
        if (selectedScheme === 'scheme-6') {
            $('.dr-custom-color-row').show();
        } else {
            $('.dr-custom-color-row').hide();
        }
    }

    // Run on load
    toggleCustomColors();

    // Run on change
    $('select[name="dashboard_report_color_scheme"]').change(function () {
        toggleCustomColors();
    });

    // Move Dashboard Widget to Top (Full Width)
    // We move the widget out of the sortables/columns and place it before the dashboard widgets area
    if ($('#dashboard_report_widget').length > 0) {
        var $widget = $('#dashboard_report_widget');
        var $dashboardWrap = $('#dashboard-widgets-wrap');

        // Remove standard drag/drop classes to prevent confusion
        $widget.removeClass('postbox').addClass('dr-full-width-panel');
        $widget.find('.hndle, .handlediv').remove(); // Remove title bar and toggle
        $widget.find('.inside').css({ padding: 0, margin: 0 }); // Clean up spacing

        // Insert before the dashboard widgets wrap or prepend to it
        // Prepending to wrap puts it inside the columns container usually, unless we target the parent
        $dashboardWrap.prepend($widget);
    }

    // Chart.js Integration
    if ($('#drSalesChart').length > 0 && typeof dr_chart_data !== 'undefined') {
        var ctx = document.getElementById('drSalesChart').getContext('2d');

        // Gradient for chart
        var gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(102, 126, 234, 0.5)'); // scheme-1 colors adapted
        gradient.addColorStop(1, 'rgba(118, 75, 162, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: dr_chart_data.labels,
                datasets: [{
                    label: 'Sales (7 Days)',
                    data: dr_chart_data.sales,
                    borderColor: '#667eea',
                    backgroundColor: gradient,
                    borderWidth: 2,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#764ba2',
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true, // Requires Chart.js 3+ logic often, default is false
                    tension: 0.4 // Smooth curves
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#777' // Text color
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            borderDash: [5, 5],
                            color: 'rgba(0,0,0,0.05)'
                        },
                        ticks: {
                            callback: function (value) {
                                return '$' + value; // Simple currency formatting
                            },
                            color: '#777'
                        }
                    }
                }
            }
        });
    }

});
