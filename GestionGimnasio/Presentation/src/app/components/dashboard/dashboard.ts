import { CurrencyPipe } from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';
import QRCode from 'qrcode';

import { environment } from '../../../environments/environment';
import { DashboardMetricas } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth.service';
import { ReportesService } from '../../shared/services/reportes.service';

interface PerfilCliente {
  nombre_completo: string;
  codigo_qr: string;
  estado_membresia: string | null;
}

@Component({
  selector: 'app-dashboard',
  imports: [CurrencyPipe, MatIconModule, RouterLink],
  templateUrl: './dashboard.html',
  styleUrl: './dashboard.css',
})
export class Dashboard implements OnInit {
  private readonly srvReportes = inject(ReportesService);
  private readonly http = inject(HttpClient);
  public readonly srvAuth = inject(AuthService);

  public readonly cargando = signal(true);
  public readonly error = signal('');
  public readonly metricas = signal<DashboardMetricas | null>(null);
  public readonly perfilCliente = signal<PerfilCliente | null>(null);
  public readonly qrDataUrl = signal('');
  public readonly errorQr = signal('');

  public readonly esStaff = computed(() => {
    const rol = this.srvAuth.userActualS().rol_id as Roles;
    return rol === Roles.Admin || rol === Roles.Entrenador;
  });

  ngOnInit(): void {
    this.cargarDatos();
  }

  public cargarDatos(): void {
    this.cargando.set(true);
    this.error.set('');

    if (this.esStaff()) {
      this.srvReportes.getDashboard().subscribe({
        next: (res) => {
          this.metricas.set(res.data);
          this.cargando.set(false);
        },
        error: () => {
          this.error.set('No se pudieron cargar las métricas del gimnasio.');
          this.cargando.set(false);
        },
      });
    } else {
      this.http
        .get<{ data: PerfilCliente }>(`${environment.servidor}/clientes/mi-perfil`)
        .subscribe({
          next: async (res) => {
            this.perfilCliente.set(res.data ?? null);
            this.qrDataUrl.set('');
            this.errorQr.set('');
            try {
              this.qrDataUrl.set(
                await QRCode.toDataURL(res.data.codigo_qr, { width: 160, margin: 1 }),
              );
            } catch {
              this.errorQr.set('No se pudo generar el código QR.');
            } finally {
              this.cargando.set(false);
            }
          },
          error: () => {
            this.error.set('No se pudo cargar tu información de socio.');
            this.cargando.set(false);
          },
        });
    }
  }
}
