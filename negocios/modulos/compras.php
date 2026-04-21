<?php
session_start();
include $_SERVER['DOCUMENT_ROOT']."/negocioencontrol/core/conexion.php";

if (!isset($_SESSION['nombre_bd_negocio'])) {
    echo "<p style='color:red; text-align:center;'>⚠️ Sesión no válida</p>";
    exit;
}

$db = new Conexion();
$conexion = $db->negocio($_SESSION['nombre_bd_negocio']);
?>

<style>
/* === WRAPPER PRINCIPAL === */
.compras-wrapper {
    background: linear-gradient(145deg, #f9fafb 0%, #e5e7eb 100%);
    padding: 30px;
    border-radius: 20px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    max-width: 950px;
    margin: auto;
}

/* === CARD MODERNA === */
.card-modern {
    border-radius: 20px;
    border: none;
    overflow: hidden;
    transition: transform 0.25s, box-shadow 0.25s;
}

.card-modern:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.12);
}

.card-modern .card-header {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    padding: 22px;
    font-size: 1.5rem;
    font-weight: 600;
    letter-spacing: 0.6px;
    text-align: center;
    color: #ffffff;
    border-bottom: 1px solid rgba(255,255,255,0.15);
}

.card-modern .card-header div {
    font-size: 0.95rem;
    opacity: 0.8;
    margin-top: 6px;
}

/* BOTÓN MOSTRAR GASTOS */
#btnMostrarGastos {
    padding: 14px 24px;
    font-size: 1.15rem;
    border-radius: 14px;
    transition: all 0.25s;
    box-shadow: 0 5px 15px rgba(37, 99, 235, 0.25);
}

#btnMostrarGastos:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(37, 99, 235, 0.35);
}

/* === FORMULARIO MODERNO === */
#formGasto {
    background: #ffffff;
    padding: 45px 40px;
    border-radius: 25px;
    box-shadow: 0 20px 45px rgba(0,0,0,0.08);
    max-width: 700px;
    margin: auto;
    transition: all 0.3s;
}

#formGasto:hover {
    box-shadow: 0 25px 60px rgba(0,0,0,0.12);
}

#formGasto .mb-4 { margin-bottom: 1.8rem !important; }

#formGasto label {
    font-size: 1rem;
    font-weight: 600;
    color: #1e293b;
    display: block;
    margin-bottom: 8px;
}

#formGasto input,
#formGasto select,
#formGasto textarea {
    width: 100%;
    border-radius: 16px;
    border: 1px solid #cbd5e1;
    padding: 14px 16px;
    font-size: 1rem;
    color: #1e293b;
    transition: all 0.3s ease;
    text-align: left;
}

#formGasto input:focus,
#formGasto select:focus,
#formGasto textarea:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
    outline: none;
}

#formGasto textarea { resize: none; min-height: 80px; }

#formGasto button {
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: #ffffff;
    border: none;
    border-radius: 20px;
    font-size: 1.15rem;
    font-weight: 600;
    padding: 14px 50px;
    cursor: pointer;
    transition: all 0.25s;
    box-shadow: 0 8px 25px rgba(34,197,94,0.25);
}

#formGasto button:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 35px rgba(34,197,94,0.45);
}

#formGasto input[type="number"] { text-align: center; }

/* === MODAL GASTOS === */
#tablaGastos {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.85);
    backdrop-filter: blur(6px);
    overflow-y: auto;
    z-index: 9999;
    padding: 30px;
}

#btnCerrarGastos {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 10001;
    padding: 8px 12px;
    border-radius: 50%;
    border: none;
    background: #ef4444;
    color: white;
    font-size: 16px;
    cursor: pointer;
}

#btnCerrarGastos:hover {
    background: #dc2626;
    transform: scale(1.05);
}

@media (max-width: 576px) {
    #btnCerrarGastos {
        top: 8px;
        right: 8px;
        padding: 6px 10px;
        font-size: 14px;
    }
}

/* TARJETAS DE GASTOS */
.gasto-card {
    background: #334155;
    color: #f1f5f9;
    border-radius: 12px;
    padding: 18px;
    transition: 0.2s;
    box-shadow: 0 0 10px rgba(0,0,0,.25);
}

.gasto-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(0,0,0,.35);
}
</style>

<div class="compras-wrapper container mt-3">

    <div class="card card-modern shadow-lg mb-4">
        <div class="card-header text-white text-center fw-bold">
            🧾 Registro de Compras y Gastos
            <div style="font-size:.9rem; opacity:.85;">Control claro y ordenado</div>
        </div>

        <div class="card-body">
            <div id="msg" class="mb-3"></div>

            <form id="formGasto" class="mx-auto">
                <div class="mb-4">
                    <label class="form-label fw-bold">👤 Usuario</label>
                    <input type="text" name="usuario" class="form-control form-control-lg text-center" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">📌 Tipo</label>
                    <select name="tipo" class="form-select form-select-lg text-center" required>
                        <option value="">Seleccione</option>
                        <option value="gasto">Gasto</option>
                        <option value="compra">Compra</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">📝 Descripción</label>
                    <textarea name="descripcion" class="form-control" rows="3" required></textarea>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">🔢 Cantidad</label>
                        <input type="number" name="cantidad" class="form-control form-control-lg text-center" min="1" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">💵 Precio unitario</label>
                        <input type="number" step="0.01" name="precio" class="form-control form-control-lg text-center" required>
                    </div>
                </div>

                <div class="d-flex justify-content-center mt-4">
                    <button type="submit" class="btn btn-success px-5 py-3 shadow" style="font-size:1.1rem;">
                        💾 Guardar registro
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-3">
        <button id="btnMostrarGastos" class="btn btn-primary shadow">📋 Ver lista de gastos</button>
    </div>
</div>

<!-- MODAL LISTADO -->
<div id="tablaGastos">
    <div style="background:#fff; padding:25px; border-radius:15px; max-width:1100px; margin:auto; position:relative;">
       <!-- BOTÓN CERRAR + FILTROS -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

    <!-- Botón Cerrar -->
    <button id="btnCerrarGastos" class="btn btn-outline-danger btn-sm fw-bold shadow-sm px-3 py-2" 
        style="border-radius:50%; font-size:1.2rem; transition: all 0.2s;">
        ✖
    </button>

    <!-- Filtros -->
    <div class="d-flex flex-wrap gap-2 align-items-center">

        <!-- Filtrar por periodo -->
        <div class="d-flex align-items-center gap-2">
            <label for="filtroPeriodoModal" class="fw-semibold mb-0">Filtrar por:</label>
            <select id="filtroPeriodoModal" class="form-select form-select-sm shadow-sm" style="min-width:120px; border-radius:10px;">
                <option value="hoy">Hoy</option>
                <option value="semana">Esta semana</option>
                <option value="mes">Este mes</option>
                <option value="todos" selected>Todos</option>
            </select>
        </div>

        <!-- Fecha específica -->
        <div class="d-flex align-items-center gap-2">
            <label for="fechaEspecificaModal" class="fw-semibold mb-0">Fecha específica:</label>
            <input type="date" id="fechaEspecificaModal" class="form-control form-control-sm shadow-sm" 
                style="min-width:150px; border-radius:10px;">
        </div>

    </div>
</div>

<style>
    /* Hover y transición suave para el botón cerrar */
    #btnCerrarGastos:hover {
        background-color: #dc2626 !important;
        transform: scale(1.1);
        box-shadow: 0 4px 12px rgba(0,0,0,0.25);
    }

    /* Sutil sombra y transición para selects e input date */
    #filtroPeriodoModal,
    #fechaEspecificaModal {
        transition: all 0.25s ease;
    }

    #filtroPeriodoModal:focus,
    #fechaEspecificaModal:focus {
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
        border-color: #2563eb;
        outline: none;
    }
</style>
        </div>

        <div id="contenidoGastos" class="row g-4 mt-2"></div>
    </div>
</div>

<script>
(function(){
    const basePath = "/negocioencontrol/negocios/compras";

    // === ELEMENTOS ===
    const formGasto = document.getElementById("formGasto");
    const msg = document.getElementById("msg");
    const btnMostrarGastos = document.getElementById("btnMostrarGastos");
    const btnCerrarGastos = document.getElementById("btnCerrarGastos");
    const tablaGastos = document.getElementById("tablaGastos");
    const contenidoGastos = document.getElementById("contenidoGastos");
    const filtroPeriodo = document.getElementById("filtroPeriodoModal");
    const fechaEspecifica = document.getElementById("fechaEspecificaModal");

    // === FUNCION PARA CREAR TARJETA ===
    function crearTarjeta(g){
        const col = document.createElement("div");
        col.className = "col-md-4 gasto-card-wrapper";
        col.style.opacity = 0;
        col.style.transition = "all 0.3s ease";

        col.innerHTML = `
            <div class="card shadow gasto-card">
                <div class="card-header bg-primary text-white fw-bold">
                    ${g.usuario} — ${g.tipo}
                </div>
                <div class="card-body">
                    <p><strong>Descripción:</strong> ${g.descripcion}</p>
                    <p><strong>Cantidad:</strong> ${g.cantidad}</p>
                    <p><strong>Precio:</strong> $${parseFloat(g.precio).toFixed(2)}</p>
                    <hr>
                    <p class="fw-bold">Total: $${(g.cantidad * g.precio).toFixed(2)}</p>
                </div>
                <div class="card-footer text-muted text-end">
                    <small>${g.fecha}</small>
                </div>
            </div>
        `;

        contenidoGastos.appendChild(col);
        setTimeout(() => col.style.opacity = 1, 10); // animación fade-in
    }

    // === FUNCION CARGAR GASTOS ===
    let gastosCache = []; // cache local para filtrar sin recargar
    function cargarGastos(){
        const periodoVal = filtroPeriodo.value;
        const fechaVal = fechaEspecifica.value;

        // Si no hay cache o se abre por primera vez, traemos datos del servidor
        fetch(basePath + "/listado_gastos.php")
            .then(res => res.json())
            .then(data => {
                gastosCache = data; // guardamos
                filtrarGastos(periodoVal, fechaVal);
            })
            .catch(err => {
                contenidoGastos.innerHTML = "<p class='text-center text-danger'>⚠️ Error al cargar gastos</p>";
                console.error(err);
            });
    }

    // === FUNCION FILTRAR GASTOS EN TIEMPO REAL ===
    function filtrarGastos(periodo, fecha){
        contenidoGastos.innerHTML = "";
        let filtrados = gastosCache;

        if(fecha){
            filtrados = filtrados.filter(g => g.fecha.startsWith(fecha));
        } else {
            const hoy = new Date();
            filtrados = filtrados.filter(g => {
                const gDate = new Date(g.fecha);
                if(periodo === "hoy") return gDate.toDateString() === hoy.toDateString();
                if(periodo === "semana"){
                    const weekStart = new Date(hoy.setDate(hoy.getDate() - hoy.getDay() + 1));
                    const weekEnd = new Date(weekStart); weekEnd.setDate(weekStart.getDate() + 6);
                    return gDate >= weekStart && gDate <= weekEnd;
                }
                if(periodo === "mes") return gDate.getMonth() === hoy.getMonth() && gDate.getFullYear() === hoy.getFullYear();
                return true;
            });
        }

        if(filtrados.length === 0){
            contenidoGastos.innerHTML = "<p class='text-center text-muted fw-bold'>⚠️ No hay gastos registrados para este filtro.</p>";
            return;
        }

        filtrados.forEach(g => crearTarjeta(g));
    }

    // === EVENTOS FORMULARIO ===
    formGasto.addEventListener("submit", function(e){
        e.preventDefault();
        const datos = new FormData(this);

        fetch(basePath + "/guardar_gasto_accion.php", {
            method: "POST",
            body: datos
        })
        .then(res => res.json())
        .then(data => {
            msg.innerHTML = `<div class="alert alert-${data.ok ? "success" : "danger"} text-center">${data.msg}</div>`;
            if(data.ok){
                formGasto.reset();
                cargarGastos();
            }
        });
    });

    // === ABRIR/CERRAR MODAL ===
    btnMostrarGastos.addEventListener("click", () => {
        tablaGastos.style.display = "block";
        cargarGastos();
    });
    btnCerrarGastos.addEventListener("click", () => tablaGastos.style.display = "none");

    // === FILTROS EN TIEMPO REAL ===
    filtroPeriodo.addEventListener("change", () => filtrarGastos(filtroPeriodo.value, fechaEspecifica.value));
    fechaEspecifica.addEventListener("input", () => filtrarGastos(filtroPeriodo.value, fechaEspecifica.value));

})();
</script>