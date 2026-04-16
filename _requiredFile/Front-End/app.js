// Konfigurasi dasar Axios
axios.defaults.baseURL = "http://localhost:8000/api";

// Deklarasi Elemen DOM
const containerList = document.getElementById("containerList");
const totalMuatanEl = document.getElementById("totalMuatan");
const containerForm = document.getElementById("containerForm");

// Fungsi 1: Mengambil dan Menampilkan Data (Read)
async function fetchContainers() {
  try {
    const response = await axios.get("/containers");
    const containers = response.data;

    let html = "";
    let totalBerat = 0;

    containers.forEach((container) => {
      totalBerat += container.weight_kg;

      // Menentukan warna badge berdasarkan status
      const badgeColor =
        container.status === "Active" ? "bg-success" : "bg-secondary";

      html += `
                <div class="col-md-6 mb-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <h5 class="card-title font-monospace fw-bold">${container.container_id}</h5>
                                <span class="badge ${badgeColor}">${container.status}</span>
                            </div>
                            <p class="card-text mb-1">Tipe: <strong>${container.waste_type}</strong></p>
                            <p class="card-text mb-3">Berat: <strong>${container.weight_kg} kg</strong></p>
                            
                            <div class="d-flex gap-2">
                                ${
                                  container.status === "Active"
                                    ? `<button class="btn btn-sm btn-warning w-100" onclick="archiveContainer('${container.container_id}')">Archive</button>`
                                    : `<button class="btn btn-sm btn-warning w-100" disabled>Archived</button>`
                                }
                                <button class="btn btn-sm btn-danger w-100" onclick="deleteContainer('${container.container_id}')">Delete</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
    });

    // Menampilkan ke layar
    containerList.innerHTML = html;
    totalMuatanEl.innerText = totalBerat;
  } catch (error) {
    console.error("Gagal mengambil data:", error);
  }
}

// Fungsi 2: Menambah Data (Create)
containerForm.addEventListener("submit", async function (e) {
  e.preventDefault(); // Mencegah halaman refresh saat submit

  // Bersihkan pesan error lama
  document.getElementById("error-container_id").innerText = "";
  document.getElementById("error-waste_type").innerText = "";
  document.getElementById("error-weight_kg").innerText = "";

  // Ambil nilai dari inputan
  const payload = {
    container_id: document.getElementById("container_id").value,
    waste_type: document.getElementById("waste_type").value,
    weight_kg: document.getElementById("weight_kg").value,
  };

  try {
    await axios.post("/containers", payload);
    alert("Data berhasil ditambahkan!");
    containerForm.reset(); // Kosongkan form
    fetchContainers(); // Refresh tabel
  } catch (error) {
    // Tangani error validasi 422 dari Backend
    if (error.response && error.response.status === 422) {
      const errors = error.response.data.errors;
      if (errors.container_id)
        document.getElementById("error-container_id").innerText =
          errors.container_id[0];
      if (errors.waste_type)
        document.getElementById("error-waste_type").innerText =
          errors.waste_type[0];
      if (errors.weight_kg)
        document.getElementById("error-weight_kg").innerText =
          errors.weight_kg[0];
    } else {
      console.error("Gagal menyimpan data:", error);
    }
  }
});

// Fungsi 3: Mengubah Status (Update)
async function archiveContainer(id) {
  try {
    await axios.patch(`/containers/${id}/archive`);
    fetchContainers(); // Refresh tabel setelah diupdate
  } catch (error) {
    console.error("Gagal mengarsipkan data:", error);
  }
}

// Fungsi 4: Menghapus Data (Delete)
async function deleteContainer(id) {
  // Alert konfirmasi bawaan browser
  if (confirm(`Yakin ingin menghapus kontainer ${id}?`)) {
    try {
      await axios.delete(`/containers/${id}`);
      fetchContainers(); // Refresh tabel setelah dihapus
    } catch (error) {
      console.error("Gagal menghapus data:", error);
    }
  }
}

// Panggil fungsi fetchContainers saat halaman pertama kali dimuat
fetchContainers();
