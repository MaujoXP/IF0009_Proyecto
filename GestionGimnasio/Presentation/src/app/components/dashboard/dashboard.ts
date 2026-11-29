import { CurrencyPipe } from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';

import { environment } from '../../../environments/environment';
import { DashboardMetricas } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth.service';
import { ReportesService } from '../../shared/services/reportes.service';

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
  public readonly perfilCliente = signal<Record<string, unknown> | null>(null);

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
        .get<{ data: Record<string, unknown> }>(`${environment.servidor}/clientes/mi-perfil`)
        .subscribe({
          next: (res) => {
            this.perfilCliente.set(res.data ?? null);
            this.cargando.set(false);
          },
          error: () => {
            this.error.set('No se pudo cargar tu información de socio.');
            this.cargando.set(false);
          },
        });
    }
  }
}