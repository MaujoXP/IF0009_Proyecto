import { CurrencyPipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';
import jsPDF from 'jspdf';
import autoTable from 'jspdf-autotable';

import {
  ReporteClienteNuevoMes,
  ReporteIngresoItem,
  ReporteMembresiaActiva,
  ReporteMembresiaVencida,
} from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth.service';
import { ReportesService } from '../../shared/services/reportes.service';

type TabReporte = 'activas' | 'ingresos' | 'nuevos' | 'vencidas';

@Component({
  selector: 'app-reportes-component',
  imports: [FormsModule, CurrencyPipe, MatIconModule],
  templateUrl: './reportes-component.html',
  styleUrl: './reportes-component.css',
})
export class ReportesComponent implements OnInit {
  private readonly srvReportes = inject(ReportesService);
  private readonly srvAuth = inject(AuthService);

  public readonly esAdmin = computed(
    () => (this.srvAuth.userActualS().rol_id as Roles) === Roles.Admin
  );

  public readonly tabActiva = signal<TabReporte>('activas');
  public readonly cargando = signal(false);
  public readonly error = signal('');

  // Reporte 1: Membresías activas
  public readonly activas = signal<ReporteMembresiaActiva[]>([]);

  // Reporte 2: Ingresos por período
  public fechaInicio = `${new Date().getFullYear()}-01-01`;
  public fechaFin = new Date().toISOString().slice(0, 10);
  public readonly ingresos = signal<ReporteIngresoItem[]>([]);
  public readonly resumenIngresos = signal({ cantidad_pagos: 0, total_ingresos: 0 });

  // Reporte 3: Clientes nuevos por mes
  public anio = new Date().getFullYear();
  public readonly nuevosMes = signal<ReporteClienteNuevoMes[]>([]);

  // Reporte 4: Membresías vencidas
  public readonly vencidas = signal<ReporteMembresiaVencida[]>([]);

  public readonly maxNuevosMes = computed(() => {
    const valores = this.nuevosMes().map((m) => Number(m.total_clientes_nuevos));
    return Math.max(1, ...valores);
  });

  public readonly ingresosPorMetodo = computed(() => {
    const mapa = new Map<string, number>();
    for (const item of this.ingresos()) {
      const actual = mapa.get(item.metodo_pago) ?? 0;
      mapa.set(item.metodo_pago, actual + Number(item.monto));
    }
    const total = Math.max(1, this.resumenIngresos().total_ingresos);
    return Array.from(mapa.entries()).map(([metodo, monto]) => ({
      metodo,
      monto,
      porcentaje: Math.round((monto / total) * 100),
    }));
  });

  ngOnInit(): void {
    this.seleccionarTab('activas');
  }

  public seleccionarTab(tab: TabReporte): void {
    this.tabActiva.set(tab);
    this.cargarReporteActual();
  }

  public cargarReporteActual(): void {
    this.cargando.set(true);
    this.error.set('');
    const tab = this.tabActiva();

    if (tab === 'activas') {
      this.srvReportes.getMembresiasActivas().subscribe({
        next: (r) => {
          this.activas.set(r.data ?? []);
          this.cargando.set(false);
        },
        error: () => this.manejarError(),
      });
    } else if (tab === 'ingresos') {
      this.srvReportes.getIngresosPeriodo(this.fechaInicio, this.fechaFin).subscribe({
        next: (r) => {
          this.ingresos.set(r.data ?? []);
          this.resumenIngresos.set({
            cantidad_pagos: r.resumen?.cantidad_pagos ?? 0,
            total_ingresos: r.resumen?.total_ingresos ?? 0,
          });
          this.cargando.set(false);
        },
        error: () => this.manejarError(),
      });
    } else if (tab === 'nuevos') {
      this.srvReportes.getClientesNuevosMes(Number(this.anio)).subscribe({
        next: (r) => {
          this.nuevosMes.set(r.data ?? []);
          this.cargando.set(false);
        },
        error: () => this.manejarError(),
      });
    } else {
      this.srvReportes.getClientesMembresiaVencida().subscribe({
        next: (r) => {
          this.vencidas.set(r.data ?? []);
          this.cargando.set(false);
        },
        error: () => this.manejarError(),
      });
    }
  }

  public exportarCsv(): void {
    const tab = this.tabActiva();
    const rutas: Record<
      TabReporte,
      'membresias-activas' | 'ingresos-periodo' | 'clientes-nuevos-mes' | 'clientes-membresia-vencida'
    > = {
      activas: 'membresias-activas',
      ingresos: 'ingresos-periodo',
      nuevos: 'clientes-nuevos-mes',
      vencidas: 'clientes-membresia-vencida',
    };

    const params: Record<string, string | number> =
      tab === 'ingresos'
        ? { fecha_inicio: this.fechaInicio, fecha_fin: this.fechaFin }
        : tab === 'nuevos'
          ? { anio: this.anio }
          : {};

    this.srvReportes.descargarCsv(rutas[tab], params).subscribe({
      next: (blob) => {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `reporte-${rutas[tab]}.csv`;
        link.click();
        URL.revokeObjectURL(url);
      },
      error: () => this.error.set('No se pudo exportar el archivo CSV.'),
    });
  }

  public exportarPdf(): void {
    const doc = new jsPDF();
    const tab = this.tabActiva();
    doc.setFontSize(14);

    if (tab === 'activas') {
      doc.text('Reporte: Membresías Activas', 14, 16);
      autoTable(doc, {
        startY: 22,
        head: [['Cédula', 'Socio', 'Plan', 'Fin', 'Días Restantes']],
        body: this.activas().map((r) => [r.cedula, r.cliente, r.plan, r.fecha_fin, String(r.dias_restantes)]),
      });
    } else if (tab === 'ingresos') {
      doc.text(`Reporte: Ingresos (${this.fechaInicio} a ${this.fechaFin})`, 14, 16);
      autoTable(doc, {
        startY: 22,
        head: [['Fecha', 'Socio', 'Plan', 'Método', 'Monto (CRC)']],
        body: this.ingresos().map((r) => [r.fecha, r.cliente, r.plan, r.metodo_pago, String(r.monto)]),
      });
    } else if (tab === 'nuevos') {
      doc.text(`Reporte: Clientes Nuevos por Mes (${this.anio})`, 14, 16);
      autoTable(doc, {
        startY: 22,
        head: [['Período', 'Mes', 'Total Clientes Nuevos']],
        body: this.nuevosMes().map((r) => [r.periodo, String(r.mes), String(r.total_clientes_nuevos)]),
      });
    } else {
      doc.text('Reporte: Clientes con Membresía Vencida', 14, 16);
      autoTable(doc, {
        startY: 22,
        head: [['Cédula', 'Socio', 'Teléfono', 'Último Plan', 'Venció', 'Días Vencida']],
        body: this.vencidas().map((r) => [
          r.cedula,
          r.cliente,
          r.telefono ?? '—',
          r.ultimo_plan,
          r.fecha_fin,
          String(r.dias_vencida),
        ]),
      });
    }

    doc.save(`reporte-${tab}.pdf`);
  }

  public porcentajeBarra(valor: number): number {
    return Math.max(8, Math.round((Number(valor) / this.maxNuevosMes()) * 100));
  }

  private manejarError(): void {
    this.error.set('No se pudo generar el reporte solicitado.');
    this.cargando.set(false);
  }
}