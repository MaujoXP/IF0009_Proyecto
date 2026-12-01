import { HttpClient } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Capacitor } from '@capacitor/core';
import { BarcodeFormat, BarcodeScanner } from '@capacitor-mlkit/barcode-scanning';
import {
  IonBackButton,
  IonButton,
  IonButtons,
  IonContent,
  IonHeader,
  IonSpinner,
  IonTitle,
  IonToolbar,
} from '@ionic/angular';
import { API_URL } from '../config';

interface ResultadoQr {
  acceso_permitido: boolean;
  message: string;
  cliente?: {
    nombre_completo: string;
    cedula: string;
    codigo_qr: string;
    plan_nombre: string | null;
    fecha_fin: string | null;
    estado_membresia: string | null;
    dias_restantes: number | null;
  };
}

@Component({
  selector: 'app-escaner',
  templateUrl: './escaner.page.html',
  styleUrls: ['./escaner.page.scss'],
  imports: [
    FormsModule,
    IonHeader,
    IonToolbar,
    IonTitle,
    IonContent,
    IonButtons,
    IonBackButton,
    IonButton,
    IonSpinner,
  ],
})
export class EscanerPage {
  private readonly http = inject(HttpClient);

  public codigoManual = '';
  public readonly cargando = signal(false);
  public readonly aviso = signal('');
  public readonly resultado = signal<ResultadoQr | null>(null);

  public async escanear(): Promise<void> {
    this.aviso.set('');

    if (!Capacitor.isNativePlatform()) {
      this.aviso.set('La cámara solo funciona en el celular o emulador. Use el ingreso manual.');
      return;
    }

    try {
      const { supported } = await BarcodeScanner.isSupported();
      if (!supported) {
        this.aviso.set('Este dispositivo no soporta el escáner. Use el ingreso manual.');
        return;
      }

      const permiso = await BarcodeScanner.requestPermissions();
      if (permiso.camera !== 'granted' && permiso.camera !== 'limited') {
        this.aviso.set('Debe permitir el acceso a la cámara para escanear el QR.');
        return;
      }

      const { available } = await BarcodeScanner.isGoogleBarcodeScannerModuleAvailable();
      if (!available) {
        await BarcodeScanner.installGoogleBarcodeScannerModule();
        this.aviso.set('Instalando módulo de cámara QR... Intente de nuevo en unos segundos.');
        return;
      }

      const { barcodes } = await BarcodeScanner.scan({ formats: [BarcodeFormat.QrCode] });
      const codigo = barcodes[0]?.rawValue;
      if (codigo) {
        this.validar(codigo);
      }
    } catch (err: unknown) {
      const detalle = err instanceof Error ? err.message : '';
      this.aviso.set(
        detalle
          ? `No se pudo abrir la cámara (${detalle}). Use el ingreso manual.`
          : 'No se pudo abrir la cámara. Use el ingreso manual.'
      );
    }
  }

  public validarManual(): void {
    const codigo = this.codigoManual.trim();
    if (!codigo) {
      this.aviso.set('Escriba el código del cliente.');
      return;
    }
    this.validar(codigo);
  }

  private validar(codigo: string): void {
    this.aviso.set('');
    this.resultado.set(null);
    this.cargando.set(true);

    this.http
      .post<ResultadoQr>(`${API_URL}/asistencias/escanear-qr`, { codigo_qr: codigo })
      .subscribe({
        next: (r) => {
          this.resultado.set(r);
          this.cargando.set(false);
        },
        error: (e) => {
          this.cargando.set(false);
          if (e.status === 404 && e.error?.message) {
            this.resultado.set({ acceso_permitido: false, message: e.error.message });
          } else {
            this.aviso.set('No se pudo validar el código. Revise la conexión.');
          }
        },
      });
  }
}