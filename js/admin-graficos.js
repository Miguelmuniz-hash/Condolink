/* CondoLink - gráficos de rosca do painel admin (Chart.js carregado via CDN em admin.php).
   Lê os dados dos atributos data-* de cada <canvas data-grafico>. Se a CDN não carregar ou
   não houver dados, mostra um aviso no lugar do gráfico e o resto da página segue normal. */
(function () {
    'use strict';

    var canvases = document.querySelectorAll('canvas[data-grafico]');
    if (!canvases.length) { return; }

    function aviso(canvas, mensagem) {
        var p = document.createElement('p');
        p.className = 'grafico-vazio';
        p.textContent = mensagem;
        canvas.parentNode.replaceChild(p, canvas);
    }

    Array.prototype.forEach.call(canvases, function (canvas) {
        var rotulos, valores, cores;
        try {
            rotulos = JSON.parse(canvas.getAttribute('data-labels'));
            valores = JSON.parse(canvas.getAttribute('data-valores'));
            cores   = JSON.parse(canvas.getAttribute('data-cores'));
        } catch (erro) {
            aviso(canvas, 'Gráfico indisponível.');
            return;
        }

        var total = valores.reduce(function (soma, v) { return soma + v; }, 0);
        if (!total) {
            aviso(canvas, 'Sem dados para exibir ainda.');
            return;
        }
        if (typeof Chart === 'undefined') {
            aviso(canvas, 'Gráfico indisponível (sem conexão com a internet).');
            return;
        }

        try {
            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: rotulos,
                    datasets: [{ data: valores, backgroundColor: cores, borderColor: '#ffffff', borderWidth: 3, hoverOffset: 6 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: '#1f2937', padding: 14, usePointStyle: true, font: { size: 13 } }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (item) {
                                    var pct = Math.round(item.parsed / total * 100);
                                    return ' ' + item.label + ': ' + item.parsed + ' (' + pct + '%)';
                                }
                            }
                        }
                    }
                }
            });
        } catch (erro) {
            aviso(canvas, 'Gráfico indisponível.');
        }
    });
})();
