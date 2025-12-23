// Variables globales
let currentCountry = "";
let universities = [];

// Elementos del DOM
const usernameSpan = document.getElementById("username");
const btnLogout = document.getElementById("btnLogout");
const countrySelect = document.getElementById("countrySelect");
const btnSearch = document.getElementById("btnSearch");
const resultsSection = document.getElementById("resultsSection");
const countryNameSpan = document.getElementById("countryName");
const universityList = document.getElementById("universityList");
const btnDownloadPDF = document.getElementById("btnDownloadPDF");
const messageContainer = document.getElementById("messageContainer");

// Verificar autenticación al cargar la página
document.addEventListener("DOMContentLoaded", async () => {
  await checkAuthentication();
});

/**
 * Verificar si el usuario está autenticado
 */
async function checkAuthentication() {
  try {
    const response = await fetch("api/check-session.php");
    const data = await response.json();

    if (!response.ok || !data.authenticated) {
      // Redirigir al login si no está autenticado
      window.location.href = "login.html";
      return;
    }

    // Mostrar nombre de usuario
    usernameSpan.textContent = data.username;
  } catch (error) {
    console.error("Error verificando autenticación:", error);
    window.location.href = "login.html";
  }
}

/**
 * Cerrar sesión
 */
btnLogout.addEventListener("click", async () => {
  try {
    await fetch("api/logout.php", { method: "POST" });
    window.location.href = "login.html";
  } catch (error) {
    console.error("Error cerrando sesión:", error);
    window.location.href = "login.html";
  }
});

/**
 * Buscar universidades
 */
btnSearch.addEventListener("click", async () => {
  const country = countrySelect.value;

  if (!country) {
    showMessage("Por favor selecciona un país", "error");
    return;
  }

  currentCountry = country;
  countryNameSpan.textContent = country;

  // Deshabilitar botón
  btnSearch.disabled = true;
  btnSearch.textContent = "Buscando...";

  // Limpiar resultados anteriores
  universityList.innerHTML =
    '<div class="loading">🔍 Buscando universidades...</div>';
  resultsSection.classList.add("active");
  messageContainer.innerHTML = "";

  try {
    // Llamar a la API de universidades
    const response = await fetch(
      `http://universities.hipolabs.com/search?country=${encodeURIComponent(
        country
      )}`
    );

    if (!response.ok) {
      throw new Error("Error en la búsqueda");
    }

    universities = await response.json();

    // Mostrar resultados
    displayUniversities(universities);
  } catch (error) {
    console.error("Error:", error);
    universityList.innerHTML =
      '<div class="no-results">❌ Error al buscar universidades. Intenta nuevamente.</div>';
  } finally {
    // Rehabilitar botón
    btnSearch.disabled = false;
    btnSearch.textContent = "Buscar Universidades";
  }
});

/**
 * Mostrar lista de universidades
 */
function displayUniversities(data) {
  if (!data || data.length === 0) {
    universityList.innerHTML =
      '<div class="no-results">No se encontraron universidades para este país.</div>';
    btnDownloadPDF.disabled = true;
    return;
  }

  btnDownloadPDF.disabled = false;

  let html = '<div class="university-list">';

  data.forEach((university) => {
    const domain =
      university.domains && university.domains[0]
        ? university.domains[0]
        : "N/A";
    const website =
      university.web_pages && university.web_pages[0]
        ? university.web_pages[0]
        : "#";

    html += `
            <div class="university-card">
                <div class="university-name">${university.name}</div>
                <div class="university-info">📍 Dominio: ${domain}</div>
                <div class="university-info">
                    🌐 Sitio web: 
                    <a href="${website}" target="_blank" class="university-website">${website}</a>
                </div>
            </div>
        `;
  });

  html += "</div>";
  universityList.innerHTML = html;
}

/**
 * Descargar PDF
 */
btnDownloadPDF.addEventListener("click", async () => {
  if (universities.length === 0) {
    showMessage("No hay universidades para descargar", "error");
    return;
  }

  btnDownloadPDF.disabled = true;
  btnDownloadPDF.textContent = "⏳ Generando PDF...";

  try {
    // Generar PDF con jsPDF
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    // Configuración inicial
    const pageWidth = doc.internal.pageSize.getWidth();
    const pageHeight = doc.internal.pageSize.getHeight();
    const margin = 20;
    let yPosition = margin;

    // Encabezado
    doc.setFontSize(18);
    doc.setFont(undefined, "bold");
    doc.text("Universidades de " + currentCountry, margin, yPosition);
    yPosition += 10;

    // Fecha y hora
    doc.setFontSize(10);
    doc.setFont(undefined, "normal");
    const now = new Date();
    const fecha = now.toLocaleDateString("es-ES");
    const hora = now.toLocaleTimeString("es-ES");
    doc.text(`Generado el: ${fecha} a las ${hora}`, margin, yPosition);
    yPosition += 10;

    // Línea separadora
    doc.line(margin, yPosition, pageWidth - margin, yPosition);
    yPosition += 10;

    // Lista de universidades
    doc.setFontSize(11);

    universities.forEach((university, index) => {
      // Verificar si necesitamos nueva página
      if (yPosition > pageHeight - 40) {
        doc.addPage();
        yPosition = margin;
      }

      // Nombre de la universidad
      doc.setFont(undefined, "bold");
      doc.text(`${index + 1}. ${university.name}`, margin, yPosition);
      yPosition += 6;

      // Dominio
      doc.setFont(undefined, "normal");
      const domain =
        university.domains && university.domains[0]
          ? university.domains[0]
          : "N/A";
      doc.text(`   Dominio: ${domain}`, margin, yPosition);
      yPosition += 6;

      // Sitio web
      const website =
        university.web_pages && university.web_pages[0]
          ? university.web_pages[0]
          : "N/A";
      doc.text(`   Web: ${website}`, margin, yPosition);
      yPosition += 10;
    });

    // Convertir PDF a Blob
    const pdfBlob = doc.output("blob");

    // Enviar PDF al backend
    await sendPDFToBackend(pdfBlob);

    // Descargar PDF en el navegador
    doc.save(`universidades_${currentCountry}_${Date.now()}.pdf`);

    showMessage("PDF generado y guardado exitosamente", "success");
  } catch (error) {
    console.error("Error generando PDF:", error);
    showMessage("Error al generar el PDF", "error");
  } finally {
    btnDownloadPDF.disabled = false;
    btnDownloadPDF.textContent = "📄 Descargar PDF";
  }
});

/**
 * Enviar PDF al backend para guardarlo
 */
async function sendPDFToBackend(pdfBlob) {
  const formData = new FormData();
  formData.append("pdf", pdfBlob);
  formData.append("pais", currentCountry);

  const response = await fetch("api/save-pdf.php", {
    method: "POST",
    body: formData,
  });

  if (!response.ok) {
    const error = await response.json();
    throw new Error(error.error || "Error guardando PDF");
  }

  return await response.json();
}

/**
 * Mostrar mensaje
 */
function showMessage(message, type) {
  messageContainer.innerHTML = `<div class="message ${type}">${message}</div>`;

  setTimeout(() => {
    messageContainer.innerHTML = "";
  }, 5000);
}
